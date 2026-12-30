<?php

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

test('users login with username and redirect to their role home while recording audit logs', function () {
    $admin = User::factory()->admin()->create(['username' => 'admin_login', 'password' => 'secret123']);
    $instructor = User::factory()->instructor()->create(['username' => 'inst_login', 'password' => 'secret123']);
    $superadmin = User::factory()->superadmin()->create(['username' => 'super_login', 'password' => 'secret123']);

    $this->post('/login', ['username' => 'admin_login', 'password' => 'secret123'])
        ->assertRedirect(route('admin.dashboard'));
    $this->assertAuthenticatedAs($admin);
    expect(ActivityLog::where('user_id', $admin->id)->where('action', ActivityAction::Login)->exists())->toBeTrue();

    $this->post('/logout')->assertRedirect(route('login'));
    expect(ActivityLog::where('user_id', $admin->id)->where('action', ActivityAction::Logout)->exists())->toBeTrue();

    $this->post('/login', ['username' => 'inst_login', 'password' => 'secret123'])
        ->assertRedirect(route('instructor.schedules.index'));
    $this->post('/logout');

    $this->post('/login', ['username' => 'super_login', 'password' => 'secret123'])
        ->assertRedirect(route('superadmin.activity-logs.index'));
});

test('failed login records audit log and soft-deleted user cannot authenticate', function () {
    $deletedUser = User::factory()->admin()->create(['username' => 'deleted_admin', 'password' => 'secret123']);
    $deletedUser->delete();

    $this->post('/login', ['username' => 'deleted_admin', 'password' => 'secret123'])
        ->assertSessionHasErrors('username');

    $this->assertGuest();
    expect(ActivityLog::where('action', ActivityAction::LoginFailed)->exists())->toBeTrue();
});

test('role middleware enforces strict separation between admin, instructor, and superadmin routes', function () {
    $admin = User::factory()->admin()->create();
    $instructor = User::factory()->instructor()->create();
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    $this->actingAs($admin)->get(route('superadmin.activity-logs.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('instructor.schedules.index'))->assertForbidden();

    $this->actingAs($instructor)->get(route('instructor.schedules.index'))->assertOk();
    $this->actingAs($instructor)->get(route('admin.dashboard'))->assertForbidden();
    $this->actingAs($instructor)->get(route('superadmin.activity-logs.index'))->assertForbidden();

    $this->actingAs($superadmin)->get(route('superadmin.activity-logs.index'))->assertOk();
    $this->actingAs($superadmin)->get(route('admin.dashboard'))->assertForbidden();
});

test('requests behind an https reverse proxy generate https asset and route urls', function () {
    $response = $this->withHeaders([
        'X-Forwarded-Proto' => 'https',
        'X-Forwarded-Host' => 'si-atma-22e614e6.up.railway.app',
        'X-Forwarded-Port' => '443',
    ])->get('http://si-atma-22e614e6.up.railway.app/');

    $response->assertOk()
        ->assertSee('action="https://si-atma-22e614e6.up.railway.app/login"', false);

    expect(asset('build/assets/app.css'))
        ->toBe('https://si-atma-22e614e6.up.railway.app/build/assets/app.css');
});
