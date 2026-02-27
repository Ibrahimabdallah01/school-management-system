<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicYear extends SchoolAwareModel
{
    use HasFactory;

    protected $fillable = ['school_id', 'name', 'start_date', 'end_date', 'is_current', 'description'];

    protected $casts = [
        'start_date' => 'date',
        'end_date'   => 'date',
        'is_current' => 'boolean',
    ];

    public function school(): BelongsTo  { return $this->belongsTo(School::class); }
    public function classes(): HasMany   { return $this->hasMany(ClassRoom::class); }
    public function exams(): HasMany     { return $this->hasMany(Exam::class); }
    public function students(): HasMany  { return $this->hasMany(Student::class); }

    public function scopeCurrent(Builder $q): Builder { return $q->where('is_current', true); }
}
