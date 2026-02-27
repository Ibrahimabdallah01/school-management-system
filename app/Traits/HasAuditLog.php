<?php

namespace App\Traits;

use App\Models\ActivityLog;

trait HasAuditLog
{
    protected static function bootHasAuditLog(): void
    {
        static::created(function ($model) {
            self::log($model, 'created');
        });

        static::updated(function ($model) {
            self::log($model, 'updated');
        });

        static::deleted(function ($model) {
            self::log($model, 'deleted');
        });
    }

    private static function log($model, string $event): void
    {
        try {
            ActivityLog::create([
                'school_id'  => $model->school_id ?? null,
                'user_id'    => auth()->id(),
                'action'     => $event,
                'model_type' => get_class($model),
                'model_id'   => $model->getKey(),
                'old_values' => $event === 'updated' ? $model->getOriginal() : null,
                'new_values' => $event === 'deleted' ? null : $model->getChanges(),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        } catch (\Exception $e) {
            // Silently fail — never break the main operation because of logging
        }
    }
}
