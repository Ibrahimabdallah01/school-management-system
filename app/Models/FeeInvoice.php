<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeInvoice extends SchoolAwareModel
{
    use HasFactory;

    protected $fillable = [
        'school_id', 'student_id', 'fee_structure_id', 'invoice_number',
        'amount', 'discount', 'discount_reason', 'fine',
        'net_amount', 'paid_amount', 'balance',
        'status', 'due_date', 'notes',
    ];

    protected $casts = [
        'amount'      => 'decimal:2',
        'discount'    => 'decimal:2',
        'fine'        => 'decimal:2',
        'net_amount'  => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'balance'     => 'decimal:2',
        'due_date'    => 'date',
    ];

    public function school(): BelongsTo       { return $this->belongsTo(School::class); }
    public function student(): BelongsTo      { return $this->belongsTo(Student::class); }
    public function feeStructure(): BelongsTo { return $this->belongsTo(FeeStructure::class); }
    public function payments(): HasMany       { return $this->hasMany(Payment::class); }

    public function scopeOverdue(Builder $q): Builder
    {
        return $q->whereIn('status', ['unpaid', 'partial'])->where('due_date', '<', today());
    }

    public function scopeUnpaid(Builder $q): Builder { return $q->where('status', 'unpaid'); }

    public function recalculate(): void
    {
        $paid    = $this->payments()->sum('amount');
        $balance = $this->net_amount - $paid;

        $this->update([
            'paid_amount' => $paid,
            'balance'     => $balance,
            'status'      => match (true) {
                $balance <= 0 => 'paid',
                $paid > 0     => 'partial',
                default       => 'unpaid',
            },
        ]);
    }
}
