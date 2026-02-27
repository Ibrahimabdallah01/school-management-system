<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradeConfiguration extends SchoolAwareModel
{
    protected $fillable = [
        'school_id', 'min_marks', 'max_marks', 'grade', 'grade_point', 'remarks',
    ];

    protected $casts = [
        'min_marks'   => 'decimal:2',
        'max_marks'   => 'decimal:2',
        'grade_point' => 'decimal:2',
    ];

    public function school(): BelongsTo { return $this->belongsTo(School::class); }

    public static function gradeFor(float $score): ?self
    {
        return static::where('min_marks', '<=', $score)
                     ->where('max_marks', '>=', $score)
                     ->first();
    }
}
