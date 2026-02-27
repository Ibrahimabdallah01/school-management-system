<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassRoom extends SchoolAwareModel
{
    use HasFactory;

    protected $table = 'classes';

    protected $fillable = [
        'school_id', 'academic_year_id', 'name', 'numeric_name', 'capacity', 'description',
    ];

    protected $casts = [
        'numeric_name' => 'integer',
        'capacity'     => 'integer',
    ];

    public function school(): BelongsTo       { return $this->belongsTo(School::class); }
    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
    public function sections(): HasMany       { return $this->hasMany(Section::class, 'class_id'); }
    public function students(): HasMany       { return $this->hasMany(Student::class, 'class_id'); }
    public function exams(): HasMany          { return $this->hasMany(Exam::class, 'class_id'); }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'class_subject')
                    ->withPivot('full_marks', 'pass_marks', 'credit_hours');
    }

    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(Teacher::class, 'class_teacher', 'class_id', 'teacher_id')
                    ->withPivot('is_class_teacher');
    }

    public function classTeacher(): ?Teacher
    {
        return $this->teachers()->wherePivot('is_class_teacher', true)->first();
    }

    public function getActiveStudentCountAttribute(): int
    {
        return $this->students()->where('is_active', true)->count();
    }
}
