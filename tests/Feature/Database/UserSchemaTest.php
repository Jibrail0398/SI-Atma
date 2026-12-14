<?php

use App\Enums\UserBranch;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

test('users table matches SI-Atma schema without legacy email columns', function () {
    expect(Schema::hasColumns('users', [
        'id', 'name', 'username', 'password', 'phone', 'branch',
        'address', 'role', 'photo', 'remember_token',
        'created_at', 'updated_at', 'deleted_at',
    ]))->toBeTrue()
        ->and(Schema::hasColumn('users', 'email'))->toBeFalse()
        ->and(Schema::hasColumn('users', 'email_verified_at'))->toBeFalse()
        ->and(Schema::hasTable('password_reset_tokens'))->toBeFalse()
        ->and(Schema::hasTable('sessions'))->toBeTrue();
});

test('user model casts enums, hashes password, enforces unique username, and supports soft deletes', function () {
    $admin = User::factory()->admin()->forBranch(UserBranch::Wirasaba)->create([
        'username' => 'admin_wirasaba',
        'password' => 'plain-secret',
        'phone' => null,
        'photo' => null,
    ]);

    expect($admin->role)->toBe(UserRole::Admin)
        ->and($admin->branch)->toBe(UserBranch::Wirasaba)
        ->and($admin->password)->not->toBe('plain-secret')
        ->and(Hash::check('plain-secret', $admin->password))->toBeTrue();

    expect(fn () => User::factory()->create(['username' => 'admin_wirasaba']))
        ->toThrow(QueryException::class);

    $admin->delete();

    expect($admin->trashed())->toBeTrue()
        ->and(User::count())->toBe(0)
        ->and(User::withTrashed()->count())->toBe(1);
});

test('user factory role states produce valid superadmin, admin, and instructor accounts', function () {
    $superadmin = User::factory()->superadmin()->create();
    $admin = User::factory()->admin()->create();
    $instructor = User::factory()->instructor()->create();

    expect($superadmin->role)->toBe(UserRole::Superadmin)
        ->and($superadmin->branch)->toBe(UserBranch::All)
        ->and($admin->role)->toBe(UserRole::Admin)
        ->and($instructor->role)->toBe(UserRole::Instructor);
});
