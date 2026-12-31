<?php

use App\Enums\Branch;
use App\Enums\CarType;
use App\Enums\ScheduleStatus;
use App\Enums\UserBranch;
use App\Models\Car;
use App\Models\Packet;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

test('admin can create and update instructor teaching branch availability and view it on the instructor list', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.instructors.store'), [
            'name' => 'Asep Sunandar',
            'username' => 'asep_inst',
            'password' => 'secret123',
            'phone' => '081234567890',
            'available_branches' => [],
            'address' => 'Jl. Galuh Mas No. 1',
        ])
        ->assertSessionHasErrors([
            'available_branches' => 'Pilih minimal satu cabang kesediaan mengajar.',
        ]);

    $this->actingAs($admin)
        ->post(route('admin.instructors.store'), [
            'name' => 'Asep Sunandar',
            'username' => 'asep_inst',
            'password' => 'secret123',
            'phone' => '081234567890',
            'available_branches' => [Branch::GaluhMas->value, Branch::Margasari->value],
            'address' => 'Jl. Galuh Mas No. 1',
        ])
        ->assertRedirect(route('admin.instructors.index'));

    $asep = User::where('username', 'asep_inst')->firstOrFail();

    expect($asep->teachingBranchValues())->toBe([Branch::Margasari->value, Branch::GaluhMas->value])
        ->and($asep->isAvailableAtBranch(Branch::GaluhMas))->toBeTrue()
        ->and($asep->isAvailableAtBranch(Branch::Margasari))->toBeTrue()
        ->and($asep->isAvailableAtBranch(Branch::Wirasaba))->toBeFalse();

    $this->actingAs($admin)
        ->get(route('admin.instructors.index'))
        ->assertOk()
        ->assertSee('Kesediaan Mengajar')
        ->assertSee('Asep Sunandar')
        ->assertSee('Galuh Mas')
        ->assertSee('Margasari');

    $this->actingAs($admin)
        ->put(route('admin.instructors.update', $asep), [
            'name' => 'Asep Sunandar',
            'username' => 'asep_inst',
            'phone' => '081234567890',
            'available_branches' => [Branch::Wirasaba->value],
            'address' => 'Jl. Wirasaba No. 2',
        ])
        ->assertRedirect(route('admin.instructors.index'));

    $asep->refresh();

    expect($asep->teachingBranchValues())->toBe([Branch::Wirasaba->value])
        ->and($asep->branch)->toBe(UserBranch::Wirasaba)
        ->and($asep->isAvailableAtBranch(Branch::Wirasaba))->toBeTrue()
        ->and($asep->isAvailableAtBranch(Branch::GaluhMas))->toBeFalse();
});

test('schedule creation and update automatically follow student branch, enforce instructor branch availability, and omit branch form inputs', function () {
    $admin = User::factory()->admin()->create();
    $asep = User::factory()->instructor()->forTeachingBranches([Branch::GaluhMas, Branch::Margasari])->create([
        'name' => 'Asep',
    ]);
    $budi = User::factory()->instructor()->forTeachingBranches([Branch::Wirasaba])->create([
        'name' => 'Budi',
    ]);
    $packet = Packet::factory()->manual()->create(['training_quota' => 10]);
    $car = Car::factory()->manual()->create(['brand' => 'Toyota Avanza', 'license_plate' => 'T 1234 AS']);
    $wirasabaStudent = Student::factory()->active()->forBranch(Branch::Wirasaba)->create([
        'packet_id' => $packet->id,
        'remaining_quota' => 10,
    ]);
    $galuhMasStudent = Student::factory()->active()->forBranch(Branch::GaluhMas)->create([
        'packet_id' => $packet->id,
        'remaining_quota' => 10,
    ]);

    $sessionDate = now()->addDays(2)->toDateString();

    // Schedule page does not render manual branch select inputs in Create/Edit modals
    $this->actingAs($admin)
        ->get(route('admin.schedules.index', ['branch' => Branch::Wirasaba->value, 'date' => $sessionDate]))
        ->assertOk()
        ->assertSee('Kapasitas Wirasaba: 1 Instruktur')
        ->assertDontSee('id="create_branch"', false)
        ->assertDontSee('id="edit_branch"', false);

    // Wirasaba student with Asep (not available in Wirasaba) -> rejected without passing branch
    $this->actingAs($admin)
        ->post(route('admin.schedules.store'), [
            'session_date' => $sessionDate,
            'time_slot' => '08:00-09:00',
            'student_id' => $wirasabaStudent->id,
            'instructor_id' => $asep->id,
            'car_id' => $car->id,
        ])
        ->assertSessionHas('toast_error', 'Instruktur Asep tidak bersedia mengajar di cabang Wirasaba.');

    expect(Schedule::count())->toBe(0);

    // Galuh Mas student with Asep (available in Galuh Mas) -> succeeds automatically with branch = GaluhMas
    $this->actingAs($admin)
        ->post(route('admin.schedules.store'), [
            'session_date' => $sessionDate,
            'time_slot' => '08:00-09:00',
            'student_id' => $galuhMasStudent->id,
            'instructor_id' => $asep->id,
            'car_id' => $car->id,
        ])
        ->assertRedirect(route('admin.schedules.index', [
            'branch' => Branch::GaluhMas->value,
            'date' => $sessionDate,
        ]));

    $schedule = Schedule::firstOrFail();
    expect($schedule->branch)->toBe(Branch::GaluhMas);

    // Updating Galuh Mas student's schedule to Budi (only Wirasaba) -> rejected
    $this->actingAs($admin)
        ->put(route('admin.schedules.update', $schedule), [
            'session_date' => $sessionDate,
            'time_slot' => '08:00-09:00',
            'instructor_id' => $budi->id,
            'car_id' => $car->id,
            'status' => ScheduleStatus::NotStarted->value,
        ])
        ->assertSessionHas('toast_error', 'Instruktur Budi tidak bersedia mengajar di cabang Galuh Mas.');

    // Updating time slot with Asep succeeds without passing branch and keeps GaluhMas
    $this->actingAs($admin)
        ->put(route('admin.schedules.update', $schedule), [
            'session_date' => $sessionDate,
            'time_slot' => '09:00-10:00',
            'instructor_id' => $asep->id,
            'car_id' => $car->id,
            'status' => ScheduleStatus::NotStarted->value,
        ])
        ->assertRedirect(route('admin.schedules.index', [
            'branch' => Branch::GaluhMas->value,
            'date' => $sessionDate,
        ]));

    expect($schedule->fresh()->branch)->toBe(Branch::GaluhMas)
        ->and($schedule->fresh()->time_slot)->toBe('09:00-10:00');
});

test('schedule availability excludes branch-ineligible instructors and already booked instructors and cars in the same session', function () {
    $admin = User::factory()->admin()->create();
    $asep = User::factory()->instructor()->forTeachingBranches([Branch::GaluhMas, Branch::Margasari])->create(['name' => 'Asep']);
    $budi = User::factory()->instructor()->forTeachingBranches([Branch::GaluhMas, Branch::Wirasaba])->create(['name' => 'Budi']);
    $avanza = Car::factory()->manual()->create(['brand' => 'Toyota Avanza', 'license_plate' => 'T 1111 AB']);
    $sigra = Car::factory()->manual()->create(['brand' => 'Daihatsu Sigra', 'license_plate' => 'T 2222 CD']);
    $packet = Packet::factory()->manual()->create(['training_quota' => 10]);
    $student = Student::factory()->active()->forBranch(Branch::GaluhMas)->create([
        'packet_id' => $packet->id,
        'remaining_quota' => 10,
    ]);

    $sessionDate = now()->addDay()->toDateString();

    // Non-admin cannot access availability endpoint
    $this->getJson(route('admin.schedules.availability', [
        'branch' => Branch::GaluhMas->value,
        'session_date' => $sessionDate,
        'time_slot' => '08:00-09:00',
    ]))->assertUnauthorized();

    $this->actingAs($asep)
        ->getJson(route('admin.schedules.availability', [
            'branch' => Branch::GaluhMas->value,
            'session_date' => $sessionDate,
            'time_slot' => '08:00-09:00',
        ]))
        ->assertForbidden();

    // Before booking: Wirasaba only lists Budi (not Asep); Galuh Mas lists both Asep and Budi
    $this->actingAs($admin)
        ->getJson(route('admin.schedules.availability', [
            'branch' => Branch::Wirasaba->value,
            'session_date' => $sessionDate,
            'time_slot' => '08:00-09:00',
        ]))
        ->assertOk()
        ->assertJsonPath('available_instructor_ids', [$budi->id]);

    // Book Asep + Avanza in Galuh Mas 08:00-09:00
    $schedule = Schedule::factory()->onGoing()->create([
        'branch' => Branch::GaluhMas,
        'session_date' => $sessionDate,
        'time_slot' => '08:00-09:00',
        'instructor_id' => $asep->id,
        'student_id' => $student->id,
        'car_id' => $avanza->id,
    ]);

    // Same session: Asep and Avanza are booked and excluded from available IDs
    $this->actingAs($admin)
        ->getJson(route('admin.schedules.availability', [
            'branch' => Branch::GaluhMas->value,
            'session_date' => $sessionDate,
            'time_slot' => '08:00-09:00',
        ]))
        ->assertOk()
        ->assertJsonPath('booked_instructor_ids', [$asep->id])
        ->assertJsonPath('booked_car_ids', [$avanza->id])
        ->assertJsonPath('booked_student_ids', [$student->id])
        ->assertJsonPath('available_instructor_ids', [$budi->id])
        ->assertJsonPath('available_car_ids', [$sigra->id]);

    // Edit mode ignoring its own schedule ID keeps Asep and Avanza available
    $this->actingAs($admin)
        ->getJson(route('admin.schedules.availability', [
            'branch' => Branch::GaluhMas->value,
            'session_date' => $sessionDate,
            'time_slot' => '08:00-09:00',
            'ignore_schedule_id' => $schedule->id,
        ]))
        ->assertOk()
        ->assertJsonPath('booked_instructor_ids', [])
        ->assertJsonPath('booked_car_ids', [])
        ->assertJsonPath('available_instructor_ids', [$asep->id, $budi->id]);

    // Cancelled schedule frees both Asep and Avanza
    $schedule->update(['status' => ScheduleStatus::Cancelled]);

    $this->actingAs($admin)
        ->getJson(route('admin.schedules.availability', [
            'branch' => Branch::GaluhMas->value,
            'session_date' => $sessionDate,
            'time_slot' => '08:00-09:00',
        ]))
        ->assertOk()
        ->assertJsonPath('booked_instructor_ids', [])
        ->assertJsonPath('booked_car_ids', [])
        ->assertJsonPath('available_instructor_ids', [$asep->id, $budi->id]);
});

test('admin can manage packet best_seller flag and public packets API exposes boolean best_seller', function () {
    $admin = User::factory()->admin()->create();

    // Create a best seller packet
    $this->actingAs($admin)
        ->post(route('admin.packets.store'), [
            'name' => 'Paket Favorit 10 Jam',
            'training_quota' => 10,
            'price' => 850000,
            'car_type' => CarType::Matic->value,
            'best_seller' => '1',
        ])
        ->assertRedirect(route('admin.packets.index'));

    // Create a regular packet (not best seller)
    $this->actingAs($admin)
        ->post(route('admin.packets.store'), [
            'name' => 'Paket Hemat 5 Jam',
            'training_quota' => 5,
            'price' => 450000,
            'car_type' => CarType::Manual->value,
            'best_seller' => '0',
        ])
        ->assertRedirect(route('admin.packets.index'));

    $bestSellerPacket = Packet::where('name', 'Paket Favorit 10 Jam')->firstOrFail();
    $regularPacket = Packet::where('name', 'Paket Hemat 5 Jam')->firstOrFail();

    expect($bestSellerPacket->best_seller)->toBeTrue()
        ->and($regularPacket->best_seller)->toBeFalse();

    // Public API returns strict boolean best_seller values without authentication
    $response = $this->getJson('/api/packets');
    $response->assertOk()
        ->assertJsonCount(2, 'data');

    $byId = collect($response->json('data'))->keyBy('id');

    expect($byId[$bestSellerPacket->id]['best_seller'])->toBeTrue()
        ->and($byId[$regularPacket->id]['best_seller'])->toBeFalse();

    // Admin toggles best_seller off on edit
    $this->actingAs($admin)
        ->put(route('admin.packets.update', $bestSellerPacket), [
            'name' => 'Paket Favorit 10 Jam',
            'training_quota' => 10,
            'price' => 850000,
            'car_type' => CarType::Matic->value,
            'best_seller' => '0',
        ])
        ->assertRedirect(route('admin.packets.index'));

    expect($bestSellerPacket->fresh()->best_seller)->toBeFalse();

    $this->getJson('/api/packets?car_type=matic')
        ->assertOk()
        ->assertJsonPath('data.0.best_seller', false);
});
