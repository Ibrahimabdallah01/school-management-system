<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public $timestamps  = false;
    public $updatable   = false;

    protected $fillable = [
        'school_id', 'user_id', 'action', 'description',
        'model_type', 'model_id',
        'old_values', 'new_values',
        'ip_address', 'user_agent', 'url', 'method',
        'created_at',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
    ];

    public function school(): BelongsTo { return $this->belongsTo(School::class); }
    public function user(): BelongsTo   { return $this->belongsTo(User::class); }

    public function scopeForSchool(Builder $q, int $schoolId): Builder
    {
        return $q->where('school_id', $schoolId);
    }

    public function scopeForModel(Builder $q, string $type, int $id): Builder
    {
        return $q->where('model_type', $type)->where('model_id', $id);
    }
}
