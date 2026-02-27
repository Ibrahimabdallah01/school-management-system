<?php

namespace App\Models;

use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends SchoolAwareModel
{
    use HasFactory, SoftDeletes, HasAuditLog;

    protected $fillable = [
        'school_id', 'user_id', 'academic_year_id', 'class_id', 'section_id',
        'student_id', 'admission_number', 'admission_date',
        'first_name', 'last_name', 'middle_name',
        'date_of_birth', 'gender', 'blood_group', 'nationality', 'religion',
        'address', 'city', 'state', 'country',
        'photo', 'previous_school', 'medical_notes',
        'is_active', 'is_promoted', 'left_date', 'left_reason',
    ];

    protected $casts = [
        'date_of_birth'  => 'date',
        'admission_date' => 'date',
        'left_date'      => 'date',
        'is_active'      => 'boolean',
        'is_promoted'    => 'boolean',
        'medical_notes'  => 'encrypted',
    ];

    // ─── Relationships ────────────────────────────────────────────

    public function user(): BelongsTo         { return $this->belongsTo(User::class); }
    public function school(): BelongsTo       { return $this->belongsTo(School::class); }
    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
    public function section(): BelongsTo      { return $this->belongsTo(Section::class); }
    public function guardian(): HasOne        { return $this->hasOne(Guardian::class); }
    public function attendances(): HasMany    { return $this->hasMany(Attendance::class); }
    public function marks(): HasMany          { return $this->hasMany(Mark::class); }
    public function feeInvoices(): HasMany    { return $this->hasMany(FeeInvoice::class); }
    public function payments(): HasMany       { return $this->hasMany(Payment::class); }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(ClassRoom::class, 'class_id');
    }

    // ─── Scopes ───────────────────────────────────────────────────

    public function scopeActive(Builder $q): Builder        { return $q->where('is_active', true); }
    public function scopeInClass(Builder $q, int $id): Builder   { return $q->where('class_id', $id); }
    public function scopeInSection(Builder $q, int $id): Builder { return $q->where('section_id', $id); }

    public function scopeInAcademicYear(Builder $q, int $id): Builder
    {
        return $q->where('academic_year_id', $id);
    }

    public function scopeSearch(Builder $q, string $term): Builder
    {
        return $q->where(fn($q) =>
            $q->where('first_name',        'like', "%{$term}%")
              ->orWhere('last_name',        'like', "%{$term}%")
              ->orWhere('student_id',       'like', "%{$term}%")
              ->orWhere('admission_number', 'like', "%{$term}%")
        );
    }

    // ─── Accessors ────────────────────────────────────────────────

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->middle_name} {$this->last_name}");
    }

    public function getAgeAttribute(): int
    {
        return $this->date_of_birth->age;
    }

    public function getPhotoUrlAttribute(): string
    {
        return $this->photo
            ? asset('storage/' . $this->photo)
            : asset('images/default-avatar.png');
    }

    public function getAttendancePercentageAttribute(): float
    {
        $total   = $this->attendances()->count();
        $present = $this->attendances()->whereIn('status', ['present', 'late'])->count();
        return $total > 0 ? round(($present / $total) * 100, 2) : 0.0;
    }
}
