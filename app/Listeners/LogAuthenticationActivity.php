<?php

namespace App\Listeners;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Events\Dispatcher;

class LogAuthenticationActivity
{
    public function handleLogin(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $request = app()->bound('request') ? request() : null;

        ActivityLog::query()->create([
            'user_id' => $event->user->id,
            'action' => ActivityAction::Login,
            'subject_type' => User::class,
            'subject_id' => (string) $event->user->id,
            'description' => sprintf('%s (@%s) berhasil masuk ke sistem', $event->user->name, $event->user->username),
            'properties' => [
                'username' => $event->user->username,
                'role' => $event->user->role->value,
            ],
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }

    public function handleLogout(Logout $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $request = app()->bound('request') ? request() : null;

        ActivityLog::query()->create([
            'user_id' => $event->user->id,
            'action' => ActivityAction::Logout,
            'subject_type' => User::class,
            'subject_id' => (string) $event->user->id,
            'description' => sprintf('%s (@%s) keluar dari sistem', $event->user->name, $event->user->username),
            'properties' => [
                'username' => $event->user->username,
            ],
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }

    public function handleFailed(Failed $event): void
    {
        $request = app()->bound('request') ? request() : null;
        $attemptedUsername = (string) ($event->credentials['username'] ?? '');
        $matchedUser = $event->user instanceof User ? $event->user : null;

        ActivityLog::query()->create([
            'user_id' => $matchedUser?->id,
            'action' => ActivityAction::LoginFailed,
            'subject_type' => $matchedUser ? User::class : null,
            'subject_id' => $matchedUser ? (string) $matchedUser->id : null,
            'description' => sprintf('Percobaan login gagal untuk username "%s"', $attemptedUsername !== '' ? $attemptedUsername : '-'),
            'properties' => [
                'attempted_username' => $attemptedUsername,
            ],
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }

    /**
     * @return array<class-string, string>
     */
    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'handleLogin',
            Logout::class => 'handleLogout',
            Failed::class => 'handleFailed',
        ];
    }
}
