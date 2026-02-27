<?php

namespace App\Models;

use App\Scopes\SchoolScope;
use App\Traits\HasAuditLog;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes, HasRoles, HasAuditLog;

    protected $fillable = [
        'school_id', 'name', 'email', 'password',
        'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at',
        'last_login_ip', 'last_login_at', 'is_active', 'avatar',
    ];

    protected $hidden = [
        'password', 'remember_token',
        'two_factor_secret', 'two_factor_recovery_codes',
    ];

    protected $casts = [
        'email_verified_at'       => 'datetime',
        'two_factor_confirmed_at' => 'datetime',
        'last_login_at'           => 'datetime',
        'is_active'               => 'boolean',
        'password'                => 'hashed',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new SchoolScope());

        static::creating(function (self $model) {
            if (empty($model->school_id) && app()->bound('current_school_id')) {
                $model->school_id = app('current_school_id');
            }
        });
    }

    // ─── Relationships ────────────────────────────────────────────

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function teacher(): HasOne
    {
        return $this->hasOne(Teacher::class);
    }

    public function guardian(): HasOne
    {
        return $this->hasOne(Guardian::class);
    }

    // ─── Role helpers ─────────────────────────────────────────────

    public function isSuperAdmin(): bool  { return $this->hasRole('super-admin'); }
    public function isSchoolAdmin(): bool { return $this->hasRole('school-admin'); }
    public function isTeacher(): bool     { return $this->hasRole('teacher'); }
    public function isStudent(): bool     { return $this->hasRole('student'); }
    public function isParent(): bool      { return $this->hasRole('parent'); }
    public function isAccountant(): bool  { return $this->hasRole('accountant'); }

    public function recordLogin(): void
    {
        $this->update([
            'last_login_at' => now(),
            'last_login_ip' => request()->ip(),
        ]);
    }
}
