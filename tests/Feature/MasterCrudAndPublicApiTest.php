<?php

use App\Enums\Branch;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StudentStatus;
use App\Enums\UserBranch;
use App\Models\ActivityLog;
use App\Models\Car;
use App\Models\Packet;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

test('admin CRUD pages enforce self-delete guard, superadmin isolation, and master referential guards', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();
    $otherAdmin = User::factory()->admin()->create(['name' => 'Admin Kedua']);
    $superadmin = User::factory()->superadmin()->create(['name' => 'Hidden Superadmin']);

    $this->actingAs($admin)
        ->get(route('admin.admins.index'))
        ->assertOk()
        ->assertSee('Admin Kedua')
        ->assertDontSee('Hidden Superadmin');

    $this->actingAs($admin)
        ->delete(route('admin.admins.destroy', $admin))
        ->assertSessionHas('toast_error');

    $this->actingAs($admin)
        ->delete(route('admin.admins.destroy', $otherAdmin))
        ->assertRedirect(route('admin.admins.index'));
    expect($otherAdmin->fresh()->trashed())->toBeTrue();

    // Car CRUD with photo upload
    $this->actingAs($admin)->post(route('admin.cars.store'), [
        'brand' => 'Honda Brio',
        'license_plate' => 't 5555 zz',
        'car_type' => 'matic',
        'photo' => UploadedFile::fake()->image('brio.jpg'),
    ])->assertRedirect(route('admin.cars.index'));

    $car = Car::where('license_plate', 'T 5555 ZZ')->firstOrFail();
    expect($car->photo)->not->toBeNull();
    Storage::disk('public')->assertExists($car->photo);

    // Packet soft-delete blocked if active student uses it
    $packet = Packet::factory()->matic()->create();
    Student::factory()->active()->create(['packet_id' => $packet->id]);

    $this->actingAs($admin)
        ->delete(route('admin.packets.destroy', $packet))
        ->assertSessionHas('toast_error');
    expect($packet->fresh()->trashed())->toBeFalse();
});

test('payment CRUD supports new student registration, existing student top-up, and quota rollback protection', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();
    $packet = Packet::factory()->manual()->create(['training_quota' => 8, 'price' => 700000]);

    // Payments page omits status input in create form, keeps it in edit form
    $this->actingAs($admin)->get(route('admin.payments.index'))
        ->assertOk()
        ->assertDontSee('id="create_payment_status"', false)
        ->assertSee('id="edit_payment_status"', false);

    // Mode 1: Student Baru (transfer requires proof, automatically approved without status input)
    $this->actingAs($admin)->post(route('admin.payments.store'), [
        'student_mode' => 'new',
        'student_name' => 'Andi Pratama',
        'student_phone' => '081234567890',
        'student_address' => 'Jl. Merdeka 10',
        'branch' => Branch::GaluhMas->value,
        'packet_id' => $packet->id,
        'payment_method' => PaymentMethod::Transfer->value,
        'payment_evidence' => UploadedFile::fake()->image('transfer.jpg'),
    ])->assertRedirect(route('admin.payments.index'));

    $student = Student::where('name', 'Andi Pratama')->firstOrFail();
    $payment = Payment::where('student_id', $student->id)->firstOrFail();

    expect($student->remaining_quota)->toBe(8)
        ->and($student->status)->toBe(StudentStatus::Active)
        ->and($payment->amount)->toBe(700000)
        ->and($payment->status)->toBe(PaymentStatus::Approved);

    // Rejecting payment fails if student already has an on_going schedule
    Schedule::factory()->onGoing()->create([
        'student_id' => $student->id,
        'car_id' => Car::factory()->manual()->create()->id,
    ]);

    $this->actingAs($admin)->put(route('admin.payments.update', $payment), [
        'branch' => Branch::GaluhMas->value,
        'packet_id' => $packet->id,
        'payment_method' => PaymentMethod::Transfer->value,
        'status' => PaymentStatus::Rejected->value,
    ])->assertSessionHas('toast_error');

    // Mode 2: Existing student top-up works for complete student (even if status=rejected is injected, always approved)
    $completeStudent = Student::factory()->complete()->forBranch(Branch::Wirasaba)->create([
        'packet_id' => $packet->id,
        'remaining_quota' => 0,
    ]);
    $maticPacket = Packet::factory()->matic()->create(['training_quota' => 10, 'price' => 900000]);

    $this->actingAs($admin)->post(route('admin.payments.store'), [
        'student_mode' => 'existing',
        'student_id' => $completeStudent->id,
        'branch' => Branch::Wirasaba->value,
        'packet_id' => $maticPacket->id,
        'payment_method' => PaymentMethod::Cash->value,
        'status' => PaymentStatus::Rejected->value,
    ])->assertRedirect(route('admin.payments.index'));

    $topUpPayment = Payment::where('student_id', $completeStudent->id)->latest('id')->firstOrFail();

    expect($completeStudent->fresh()->packet_id)->toBe($maticPacket->id)
        ->and($completeStudent->fresh()->remaining_quota)->toBe(10)
        ->and($completeStudent->fresh()->status)->toBe(StudentStatus::Active)
        ->and($topUpPayment->status)->toBe(PaymentStatus::Approved);
});

test('public packets API returns active packets without auth and superadmin views redacted audit logs', function () {
    $matic = Packet::factory()->matic()->create(['name' => 'Paket Matic 10', 'price' => 850000]);
    $manual = Packet::factory()->manual()->create(['name' => 'Paket Manual 10', 'price' => 750000]);
    $deleted = Packet::factory()->manual()->create(['name' => 'Paket Lama']);
    $deleted->delete();

    $response = $this->getJson('/api/packets');
    $response->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonMissing(['name' => 'Paket Lama'])
        ->assertJsonMissingPath('data.0.deleted_at');

    $this->getJson('/api/packets?car_type=matic')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $matic->id);

    $superadmin = User::factory()->superadmin()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->put(route('admin.admins.update', $admin), [
        'name' => 'Admin Updated',
        'username' => $admin->username,
        'password' => 'newsecret123',
        'branch' => UserBranch::All->value,
        'address' => $admin->address,
    ])->assertRedirect();

    $updateLog = ActivityLog::where('subject_id', (string) $admin->id)
        ->latest('id')
        ->firstOrFail();

    expect($updateLog->properties['new']['password'] ?? null)->toBe('[DIUBAH]');

    $this->actingAs($superadmin)
        ->get(route('superadmin.activity-logs.index'))
        ->assertOk()
        ->assertSee('Log Aktivitas Sistem')
        ->assertSee('[DIUBAH]');
});
