<?php

namespace App\Models;

use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends SchoolAwareModel
{
    use HasFactory, HasAuditLog;

    protected $fillable = [
        'school_id', 'fee_invoice_id', 'student_id',
        'receipt_number', 'amount', 'payment_method',
        'transaction_id', 'cheque_number', 'bank_reference',
        'payment_date', 'notes', 'received_by',
    ];

    protected $casts = [
        'amount'       => 'decimal:2',
        'payment_date' => 'date',
    ];

    public function school(): BelongsTo    { return $this->belongsTo(School::class); }
    public function student(): BelongsTo   { return $this->belongsTo(Student::class); }
    public function invoice(): BelongsTo   { return $this->belongsTo(FeeInvoice::class, 'fee_invoice_id'); }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function feeInvoice(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
    return $this->belongsTo(\App\Models\FeeInvoice::class, 'fee_invoice_id');
    }
}
