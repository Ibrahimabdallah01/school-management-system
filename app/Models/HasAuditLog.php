<?php

namespace App\Traits;

use App\Models\ActivityLog;

trait HasAuditLog
{
    protected static function bootHasAuditLog(): void
    {
        foreach (['created', 'updated', 'deleted'] as $event) {
            static::$event(function (self $model) use ($event) {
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
            });
        }
    }
}
