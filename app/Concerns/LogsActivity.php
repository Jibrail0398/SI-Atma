<?php

namespace App\Concerns;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait LogsActivity
{
    /**
     * Sensitive attributes stripped or masked before storing in activity_logs.
     *
     * @var list<string>
     */
    private static array $activityRedactedAttributes = [
        'password',
        'remember_token',
    ];

    /**
     * Attributes ignored when determining whether an update is meaningful.
     *
     * @var list<string>
     */
    private static array $activityIgnoredAttributes = [
        'updated_at',
        'remember_token',
    ];

    public static function bootLogsActivity(): void
    {
        static::created(static function (Model $model): void {
            self::writeActivityLog(
                model: $model,
                action: ActivityAction::Created,
                properties: ['new' => self::sanitizeActivityAttributes($model->getAttributes())],
            );
        });

        static::updated(static function (Model $model): void {
            $changes = array_diff_key(
                $model->getChanges(),
                array_flip(self::$activityIgnoredAttributes),
            );

            if ($changes === []) {
                return;
            }

            $oldValues = [];
            $newValues = [];

            foreach ($changes as $key => $newValue) {
                if (in_array($key, self::$activityRedactedAttributes, true)) {
                    if ($key === 'password') {
                        $oldValues[$key] = '[TERSEMBUNYI]';
                        $newValues[$key] = '[DIUBAH]';
                    }

                    continue;
                }

                $oldValues[$key] = $model->getRawOriginal($key);
                $newValues[$key] = $newValue;
            }

            if ($newValues === []) {
                return;
            }

            self::writeActivityLog(
                model: $model,
                action: ActivityAction::Updated,
                properties: [
                    'old' => $oldValues,
                    'new' => $newValues,
                ],
            );
        });

        static::deleted(static function (Model $model): void {
            self::writeActivityLog(
                model: $model,
                action: ActivityAction::Deleted,
                properties: ['old' => self::sanitizeActivityAttributes($model->getAttributes())],
            );
        });
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    private static function writeActivityLog(Model $model, ActivityAction $action, array $properties): void
    {
        $request = app()->bound('request') ? request() : null;
        $actor = Auth::user();
        $actorLabel = $actor?->name ?? 'Sistem';
        $entityLabel = self::activityEntityLabel($model);
        $verb = match ($action) {
            ActivityAction::Created => 'menambahkan',
            ActivityAction::Updated => 'memperbarui',
            ActivityAction::Deleted => 'menghapus',
            default => $action->label(),
        };

        ActivityLog::query()->create([
            'user_id' => $actor?->getAuthIdentifier(),
            'action' => $action,
            'subject_type' => $model::class,
            'subject_id' => (string) $model->getKey(),
            'description' => sprintf('%s %s data %s (#%s)', $actorLabel, $verb, $entityLabel, (string) $model->getKey()),
            'properties' => $properties,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private static function sanitizeActivityAttributes(array $attributes): array
    {
        foreach (self::$activityRedactedAttributes as $sensitive) {
            unset($attributes[$sensitive]);
        }

        return $attributes;
    }

    private static function activityEntityLabel(Model $model): string
    {
        return match (class_basename($model)) {
            'User' => 'Pengguna',
            'Packet' => 'Paket',
            'Car' => 'Mobil',
            'Student' => 'Siswa',
            'Payment' => 'Pembayaran',
            'Schedule' => 'Jadwal',
            default => class_basename($model),
        };
    }
}
