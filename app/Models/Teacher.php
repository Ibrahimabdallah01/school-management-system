<?php

namespace App\Models;

use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Teacher extends SchoolAwareModel
{
    use HasFactory, SoftDeletes, HasAuditLog;

    protected $fillable = [
        'school_id', 'user_id', 'employee_id',
        'first_name', 'last_name', 'date_of_birth', 'gender',
        'phone', 'phone_alt', 'photo',
        'qualification', 'specialization', 'experience_years',
        'joining_date', 'leaving_date', 'employment_type',
        'salary_amount', 'salary_type',
        'bank_name', 'bank_account', 'bank_branch',
        'is_active',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'joining_date'  => 'date',
        'leaving_date'  => 'date',
        'salary_amount' => 'decimal:2',
        'is_active'     => 'boolean',
        'bank_account'  => 'encrypted',
    ];

    protected $hidden = ['bank_account', 'bank_branch'];

    // ─── Relationships ────────────────────────────────────────────

    public function user(): BelongsTo   { return $this->belongsTo(User::class); }
    public function school(): BelongsTo { return $this->belongsTo(School::class); }

    public function attendancesTaken(): HasMany
    {
        return $this->hasMany(Attendance::class, 'taken_by');
    }

    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(ClassRoom::class, 'class_teacher', 'teacher_id', 'class_id')
                    ->withPivot('is_class_teacher');
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'subject_teacher', 'teacher_id', 'subject_id')
                    ->withPivot('class_id');
    }

    // ─── Scopes ───────────────────────────────────────────────────

    public function scopeActive(Builder $q): Builder { return $q->where('is_active', true); }

    public function scopeSearch(Builder $q, string $term): Builder
    {
        return $q->where(fn($q) =>
            $q->where('first_name',   'like', "%{$term}%")
              ->orWhere('last_name',  'like', "%{$term}%")
              ->orWhere('employee_id','like', "%{$term}%")
        );
    }

    // ─── Accessors ────────────────────────────────────────────────

    public function getFullNameAttribute(): string  { return "{$this->first_name} {$this->last_name}"; }
    public function getPhotoUrlAttribute(): string
    {
        return $this->photo ? asset('storage/' . $this->photo) : asset('images/default-avatar.png');
    }
}
