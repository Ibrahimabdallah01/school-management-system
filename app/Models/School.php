<?php

namespace App\Models;

use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class School extends Model
{
    use HasFactory, SoftDeletes, HasAuditLog;

    protected $fillable = [
        'name', 'slug', 'email', 'phone', 'address', 'logo', 'website',
        'subscription_plan', 'trial_ends_at', 'subscription_ends_at',
        'settings', 'timezone', 'currency', 'academic_term', 'is_active',
    ];

    protected $casts = [
        'settings'             => 'array',
        'is_active'            => 'boolean',
        'trial_ends_at'        => 'datetime',
        'subscription_ends_at' => 'datetime',
    ];

    protected $hidden = ['deleted_at'];

    // ─── Relationships ────────────────────────────────────────────

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function teachers(): HasMany
    {
        return $this->hasMany(Teacher::class);
    }

    public function academicYears(): HasMany
    {
        return $this->hasMany(AcademicYear::class);
    }

    public function classes(): HasMany
    {
        return $this->hasMany(ClassRoom::class);
    }

    // ─── Helpers ─────────────────────────────────────────────────

    public function currentAcademicYear(): ?AcademicYear
    {
        return $this->academicYears()->where('is_current', true)->first();
    }

    public function isOnTrial(): bool
    {
        return $this->subscription_plan === 'trial'
            && $this->trial_ends_at?->isFuture();
    }

    public function hasActiveSubscription(): bool
    {
        return $this->isOnTrial()
            || ($this->subscription_ends_at?->isFuture() ?? false);
    }
}
