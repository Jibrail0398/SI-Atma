<?php

namespace App\Models;

use App\Concerns\LogsActivity;
use App\Enums\UserBranch;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'password', 'phone', 'branch', 'address', 'role', 'photo'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, LogsActivity, Notifiable, SoftDeletes {
        SoftDeletes::forceDelete as protected performForceDelete;
    }

    /**
     * Force a hard delete on a soft deleted model while resetting state if restricted.
     */
    public function forceDelete(): ?bool
    {
        try {
            return $this->performForceDelete();
        } finally {
            $this->forceDeleting = false;
        }
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'branch' => UserBranch::class,
            'role' => UserRole::class,
            'password' => 'hashed',
        ];
    }

    /**
     * Get the training schedules assigned to this user as an instructor.
     *
     * @return HasMany<Schedule, $this>
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'instructor_id');
    }

    /**
     * Get the activity logs recorded for this user.
     *
     * @return HasMany<ActivityLog, $this>
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }
}
