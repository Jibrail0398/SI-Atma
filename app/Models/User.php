<?php

namespace App\Models;

use App\Concerns\LogsActivity;
use App\Enums\Branch;
use App\Enums\UserBranch;
use App\Enums\UserRole;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'password', 'phone', 'branch', 'available_branches', 'address', 'role', 'photo'])]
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
            'available_branches' => 'array',
            'role' => UserRole::class,
            'password' => 'hashed',
        ];
    }

    /**
     * Determine whether this user can access and manage all branches.
     */
    public function canAccessAllBranches(): bool
    {
        return $this->branch === null || $this->branch === UserBranch::All;
    }

    /**
     * Resolve the single branch this user is restricted to, or null when unrestricted.
     */
    public function managedBranch(): ?Branch
    {
        if ($this->canAccessAllBranches()) {
            return null;
        }

        return Branch::from($this->branch->value);
    }

    /**
     * Resolve the list of branches this user is allowed to access.
     *
     * @return list<Branch>
     */
    public function accessibleBranches(): array
    {
        $managedBranch = $this->managedBranch();

        return $managedBranch !== null ? [$managedBranch] : Branch::cases();
    }

    /**
     * Resolve the string values of branches this user is allowed to access.
     *
     * @return list<string>
     */
    public function accessibleBranchValues(): array
    {
        return array_map(
            static fn (Branch $branch): string => $branch->value,
            $this->accessibleBranches()
        );
    }

    /**
     * Determine whether this user is authorized to manage records for the given branch.
     */
    public function canManageBranch(Branch $branch): bool
    {
        return $this->canAccessAllBranches() || $this->managedBranch() === $branch;
    }

    /**
     * Determine whether this user is authorized to manage an admin assigned to the given user branch.
     */
    public function canManageUserBranch(UserBranch $branch): bool
    {
        return $this->canAccessAllBranches() || $this->branch === $branch;
    }

    /**
     * Resolve the ordered list of branches where this instructor is available to teach.
     *
     * @return list<Branch>
     */
    public function teachingBranches(): array
    {
        $configured = $this->available_branches;

        if (is_array($configured) && $configured !== []) {
            $resolved = [];
            foreach (Branch::cases() as $branch) {
                if (in_array($branch->value, $configured, true)) {
                    $resolved[] = $branch;
                }
            }

            if ($resolved !== []) {
                return $resolved;
            }
        }

        if ($this->branch === null || $this->branch === UserBranch::All) {
            return Branch::cases();
        }

        return [Branch::from($this->branch->value)];
    }

    /**
     * Resolve the string values of branches where this instructor is available to teach.
     *
     * @return list<string>
     */
    public function teachingBranchValues(): array
    {
        return array_map(
            static fn (Branch $branch): string => $branch->value,
            $this->teachingBranches()
        );
    }

    /**
     * Determine whether this instructor is willing to teach at the given branch.
     */
    public function isAvailableAtBranch(Branch $branch): bool
    {
        return in_array($branch, $this->teachingBranches(), true);
    }

    /**
     * Filter instructors who are available to teach at the given branch.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function availableAtBranch(Builder $query, Branch $branch): void
    {
        $query->where(static function (Builder $subQuery) use ($branch): void {
            $subQuery->whereJsonContains('available_branches', $branch->value)
                ->orWhere(static function (Builder $legacyQuery) use ($branch): void {
                    $legacyQuery->whereNull('available_branches')
                        ->whereIn('branch', [UserBranch::All->value, $branch->value]);
                });
        });
    }

    /**
     * Determine whether this instructor is on holiday on the given date.
     */
    public function isOnHolidayOn(CarbonInterface|string $date): bool
    {
        $dateString = $date instanceof CarbonInterface
            ? $date->toDateString()
            : Carbon::parse($date)->toDateString();

        if ($this->relationLoaded('holidays')) {
            return $this->holidays->contains(
                static fn (InstructorHoliday $holiday): bool => $holiday->holiday_date->toDateString() === $dateString
            );
        }

        return $this->holidays()
            ->whereDate('holiday_date', $dateString)
            ->exists();
    }

    /**
     * Filter instructors who are not on holiday on the given date.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function notOnHolidayOn(Builder $query, CarbonInterface|string $date): void
    {
        $dateString = $date instanceof CarbonInterface
            ? $date->toDateString()
            : Carbon::parse($date)->toDateString();

        $query->whereDoesntHave('holidays', static function (Builder $subQuery) use ($dateString): void {
            $subQuery->whereDate('holiday_date', $dateString);
        });
    }

    /**
     * Get the holiday dates assigned to this instructor.
     *
     * @return HasMany<InstructorHoliday, $this>
     */
    public function holidays(): HasMany
    {
        return $this->hasMany(InstructorHoliday::class, 'instructor_id');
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
