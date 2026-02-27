<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Mark extends SchoolAwareModel
{
    use HasFactory;

    protected $fillable = [
        'school_id', 'exam_id', 'student_id', 'subject_id',
        'marks_obtained', 'full_marks', 'pass_marks',
        'grade', 'grade_point', 'is_absent', 'remarks', 'entered_by',
    ];

    protected $casts = [
        'marks_obtained' => 'decimal:2',
        'full_marks'     => 'decimal:2',
        'pass_marks'     => 'decimal:2',
        'grade_point'    => 'decimal:2',
        'is_absent'      => 'boolean',
    ];

    public function exam(): BelongsTo    { return $this->belongsTo(Exam::class); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }

    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }

    public function getPercentageAttribute(): float
    {
        return $this->full_marks > 0
            ? round(($this->marks_obtained / $this->full_marks) * 100, 2)
            : 0;
    }

    public function getIsPassAttribute(): bool
    {
        return !$this->is_absent && $this->marks_obtained >= $this->pass_marks;
    }
}
