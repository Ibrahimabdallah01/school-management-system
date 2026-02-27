<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeStructure extends SchoolAwareModel
{
    use HasFactory;

    protected $fillable = [
        'school_id', 'academic_year_id', 'class_id',
        'name', 'amount', 'fee_type', 'due_date',
        'is_recurring', 'recurrence', 'description', 'is_active',
    ];

    protected $casts = [
        'amount'       => 'decimal:2',
        'due_date'     => 'date',
        'is_recurring' => 'boolean',
        'is_active'    => 'boolean',
    ];

    public function school(): BelongsTo       { return $this->belongsTo(School::class); }
    public function academicYear(): BelongsTo { return $this->belongsTo(AcademicYear::class); }
    public function classroom(): BelongsTo    { return $this->belongsTo(ClassRoom::class, 'class_id'); }
    public function invoices(): HasMany       { return $this->hasMany(FeeInvoice::class); }

    public function scopeActive(Builder $q): Builder { return $q->where('is_active', true); }
}
