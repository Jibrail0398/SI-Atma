<?php

namespace App\Models;

use App\Concerns\LogsActivity;
use App\Enums\CarType;
use Database\Factories\PacketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'training_quota', 'price', 'car_type', 'best_seller'])]
class Packet extends Model
{
    /** @use HasFactory<PacketFactory> */
    use HasFactory, LogsActivity, SoftDeletes {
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
            'training_quota' => 'integer',
            'price' => 'integer',
            'car_type' => CarType::class,
            'best_seller' => 'boolean',
        ];
    }

    /**
     * Get the students currently assigned to this packet.
     *
     * @return HasMany<Student, $this>
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    /**
     * Get the payments associated with this packet.
     *
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
