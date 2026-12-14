<?php

namespace App\Models;

use App\Concerns\LogsActivity;
use App\Enums\Branch;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['student_id', 'packet_id', 'branch', 'amount', 'payment_method', 'payment_evidence', 'status'])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory, HasUuids, LogsActivity, SoftDeletes {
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
            'branch' => Branch::class,
            'amount' => 'integer',
            'payment_method' => PaymentMethod::class,
            'status' => PaymentStatus::class,
        ];
    }

    /**
     * Get the student associated with the payment, including soft-deleted students.
     *
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    /**
     * Get the packet associated with the payment, including soft-deleted packets.
     *
     * @return BelongsTo<Packet, $this>
     */
    public function packet(): BelongsTo
    {
        return $this->belongsTo(Packet::class)->withTrashed();
    }
}
