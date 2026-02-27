<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends SchoolAwareModel
{
    use HasFactory;

    protected $fillable = [
        'school_id', 'academic_year_id', 'class_id',
        'name', 'type', 'start_date', 'end_date',
        'description', 'is_published', 'published_at',
    ];

    protected $casts = [
        'start_date'   => 'date',
        'end_date'     => 'date',
        'is_published' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function school(): BelongsTo       { return $this->belongsTo(School::class); }
    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
    public function classroom(): BelongsTo    { return $this->belongsTo(ClassRoom::class, 'class_id'); }
    public function marks(): HasMany          { return $this->hasMany(Mark::class); }

    public function scopePublished(Builder $q): Builder { return $q->where('is_published', true); }

    public function publish(): void
    {
        $this->update(['is_published' => true, 'published_at' => now()]);
    }
}
