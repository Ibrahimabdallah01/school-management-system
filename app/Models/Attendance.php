<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends SchoolAwareModel
{
    use HasFactory;

    protected $fillable = [
        'school_id', 'student_id', 'class_id', 'section_id',
        'academic_year_id', 'taken_by',
        'date', 'status', 'arrival_time', 'remarks',
    ];

    protected $casts = [
        'date'         => 'date',
        'arrival_time' => 'datetime:H:i',
    ];

    public function student(): BelongsTo      { return $this->belongsTo(Student::class); }
    public function classroom(): BelongsTo    { return $this->belongsTo(ClassRoom::class, 'class_id'); }
    public function section(): BelongsTo      { return $this->belongsTo(Section::class); }
    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }

    public function takenBy(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'taken_by');
    }

    // ─── Scopes ───────────────────────────────────────────────────

    public function scopeForDate(Builder $q, string $date): Builder
    {
        return $q->whereDate('date', $date);
    }

    public function scopeForMonth(Builder $q, int $year, int $month): Builder
    {
        return $q->whereYear('date', $year)->whereMonth('date', $month);
    }

    public function scopePresent(Builder $q): Builder
    {
        return $q->whereIn('status', ['present', 'late']);
    }
}
