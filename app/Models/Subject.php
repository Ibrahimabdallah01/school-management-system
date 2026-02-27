<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends SchoolAwareModel
{
    use HasFactory;

    protected $fillable = [
        'school_id', 'name', 'code', 'type',
        'full_marks', 'pass_marks', 'credit_hours',
        'is_optional', 'description',
    ];

    protected $casts = [
        'full_marks'   => 'integer',
        'pass_marks'   => 'integer',
        'credit_hours' => 'decimal:1',
        'is_optional'  => 'boolean',
    ];

    public function school(): BelongsTo { return $this->belongsTo(School::class); }
    public function marks(): HasMany    { return $this->hasMany(Mark::class); }

    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(ClassRoom::class, 'class_subject')
                    ->withPivot('full_marks', 'pass_marks', 'credit_hours');
    }

    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(Teacher::class, 'subject_teacher', 'subject_id', 'teacher_id')
                    ->withPivot('class_id');
    }

    public function scopeSearch(Builder $q, string $term): Builder
    {
        return $q->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%");
    }
}
