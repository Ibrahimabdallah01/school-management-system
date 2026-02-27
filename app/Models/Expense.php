<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends SchoolAwareModel
{
    protected $fillable = [
        'school_id', 'category', 'title', 'description',
        'amount', 'expense_date', 'receipt_path', 'reference',
        'created_by', 'approved_by', 'status',
    ];

    protected $casts = [
        'amount'       => 'decimal:2',
        'expense_date' => 'date',
    ];

    public function school(): BelongsTo   { return $this->belongsTo(School::class); }
    public function creator(): BelongsTo  { return $this->belongsTo(User::class, 'created_by'); }
    public function approver(): BelongsTo { return $this->belongsTo(User::class, 'approved_by'); }

    public function scopeApproved(Builder $q): Builder { return $q->where('status', 'approved'); }

    public function scopeForMonth(Builder $q, int $year, int $month): Builder
    {
        return $q->whereYear('expense_date', $year)->whereMonth('expense_date', $month);
    }
}
