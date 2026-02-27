<?php

namespace App\Services\Finance;

use App\Models\Expense;
use App\Models\FeeInvoice;
use App\Models\FeeStructure;
use App\Models\Payment;
use App\Models\Student;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FinanceService
{
    // ── Fee Structures ────────────────────────────────────────

    public function paginateFeeStructures(array $filters = []): LengthAwarePaginator
    {
        return FeeStructure::with(['academicYear:id,name', 'classroom:id,name'])
            ->when($filters['academic_year_id'] ?? null, fn($q, $v) => $q->where('academic_year_id', $v))
            ->when($filters['class_id']         ?? null, fn($q, $v) => $q->where('class_id', $v))
            ->when($filters['fee_type']         ?? null, fn($q, $v) => $q->where('fee_type', $v))
            ->latest()
            ->paginate(20);
    }

    public function createFeeStructure(array $data): FeeStructure
    {
        return FeeStructure::create([
            'school_id' => app('current_school_id'),
            ...$data,
        ]);
    }

    public function updateFeeStructure(int $id, array $data): FeeStructure
    {
        $fee = FeeStructure::findOrFail($id);
        $fee->update($data);
        return $fee->fresh();
    }

    public function deleteFeeStructure(int $id): bool
    {
        return (bool) FeeStructure::findOrFail($id)->delete();
    }

    // ── Invoices ──────────────────────────────────────────────

    public function generateInvoices(int $feeStructureId, ?int $classId = null): int
    {
        $feeStructure = FeeStructure::findOrFail($feeStructureId);

        $students = Student::active()
            ->when($classId, fn($q) => $q->inClass($classId))
            ->when(!$classId && $feeStructure->class_id,
                fn($q) => $q->inClass($feeStructure->class_id)
            )
            ->get();

        $count = 0;
        foreach ($students as $student) {
            // Skip if invoice already exists
            $exists = FeeInvoice::where('student_id', $student->id)
                ->where('fee_structure_id', $feeStructureId)
                ->exists();

            if (!$exists) {
                FeeInvoice::create([
                    'school_id'        => app('current_school_id'),
                    'student_id'       => $student->id,
                    'fee_structure_id' => $feeStructureId,
                    'invoice_number'   => $this->generateInvoiceNumber(),
                    'amount'           => $feeStructure->amount,
                    'discount'         => 0,
                    'fine'             => 0,
                    'net_amount'       => $feeStructure->amount,
                    'paid_amount'      => 0,
                    'balance'          => $feeStructure->amount,
                    'status'           => 'unpaid',
                    'due_date'         => $feeStructure->due_date,
                ]);
                $count++;
            }
        }

        return $count;
    }

    public function getStudentInvoices(int $studentId): \Illuminate\Database\Eloquent\Collection
    {
        return FeeInvoice::with(['feeStructure:id,name,fee_type'])
            ->where('student_id', $studentId)
            ->latest()
            ->get();
    }

    public function applyDiscount(int $invoiceId, float $discount, string $reason): FeeInvoice
    {
        $invoice = FeeInvoice::findOrFail($invoiceId);

        if ($discount > $invoice->amount) {
            throw new \InvalidArgumentException('Discount cannot exceed invoice amount.');
        }

        $netAmount = $invoice->amount - $discount + $invoice->fine;
        $balance   = $netAmount - $invoice->paid_amount;

        $invoice->update([
            'discount'        => $discount,
            'discount_reason' => $reason,
            'net_amount'      => $netAmount,
            'balance'         => $balance,
            'status'          => $this->resolveStatus($balance, $invoice->paid_amount),
        ]);

        return $invoice->fresh();
    }

    // ── Payments ──────────────────────────────────────────────

    public function recordPayment(array $data, int $receivedByUserId): Payment
    {
        return DB::transaction(function () use ($data, $receivedByUserId) {
            $invoice = FeeInvoice::with('student')->findOrFail($data['fee_invoice_id']);

            if ($invoice->status === 'paid') {
                throw new \RuntimeException('Invoice is already fully paid.');
            }

            if ($data['amount'] > $invoice->balance) {
                throw new \InvalidArgumentException(
                    "Payment amount ({$data['amount']}) exceeds balance ({$invoice->balance})."
                );
            }

            // Create payment record
            $payment = Payment::create([
                'school_id'      => app('current_school_id'),
                'fee_invoice_id' => $invoice->id,
                'student_id'     => $invoice->student_id,
                'receipt_number' => $this->generateReceiptNumber(),
                'amount'         => $data['amount'],
                'payment_method' => $data['payment_method'],
                'payment_date'   => $data['payment_date'],
                'transaction_id' => $data['transaction_id'] ?? null,
                'cheque_number'  => $data['cheque_number']  ?? null,
                'bank_reference' => $data['bank_reference'] ?? null,
                'notes'          => $data['notes']          ?? null,
                'received_by'    => $receivedByUserId,
            ]);

            // Update invoice
            $newPaid    = $invoice->paid_amount + $data['amount'];
            $newBalance = $invoice->net_amount  - $newPaid;

            $invoice->update([
                'paid_amount' => $newPaid,
                'balance'     => max(0, $newBalance),
                'status'      => $this->resolveStatus($newBalance, $newPaid),
            ]);

            return $payment->load('feeInvoice');
        });
    }

    public function getPaymentHistory(int $studentId): \Illuminate\Database\Eloquent\Collection
    {
        return Payment::with(['feeInvoice.feeStructure:id,name,fee_type'])
            ->where('student_id', $studentId)
            ->latest('payment_date')
            ->get();
    }

    // ── Expenses ──────────────────────────────────────────────

    public function createExpense(array $data, int $createdByUserId): Expense
    {
        return Expense::create([
            'school_id'  => app('current_school_id'),
            'created_by' => $createdByUserId,
            ...$data,
        ]);
    }

    public function paginateExpenses(array $filters = []): LengthAwarePaginator
    {
        return Expense::with(['creator:id,name'])
            ->when($filters['category']     ?? null, fn($q, $v) => $q->where('category', $v))
            ->when($filters['status']       ?? null, fn($q, $v) => $q->where('status', $v))
            ->when($filters['from_date']    ?? null, fn($q, $v) => $q->whereDate('expense_date', '>=', $v))
            ->when($filters['to_date']      ?? null, fn($q, $v) => $q->whereDate('expense_date', '<=', $v))
            ->latest('expense_date')
            ->paginate(20);
    }

    public function approveExpense(int $id, int $approvedByUserId): Expense
    {
        $expense = Expense::findOrFail($id);
        $expense->update([
            'status'      => 'approved',
            'approved_by' => $approvedByUserId,
        ]);
        return $expense;
    }

    // ── Summary ───────────────────────────────────────────────

    public function getSummary(int $academicYearId): array
    {
        $schoolId = app('current_school_id');

        $totalInvoiced = FeeInvoice::where('school_id', $schoolId)
            ->whereHas('feeStructure', fn($q) => $q->where('academic_year_id', $academicYearId))
            ->sum('net_amount');

        $totalCollected = Payment::where('school_id', $schoolId)
            ->whereHas('feeInvoice.feeStructure', fn($q) =>
                $q->where('academic_year_id', $academicYearId)
            )
            ->sum('amount');

        $totalExpenses = Expense::where('school_id', $schoolId)
            ->where('status', 'approved')
            ->sum('amount');

        $overdueCount = FeeInvoice::where('school_id', $schoolId)
            ->where('status', 'unpaid')
            ->where('due_date', '<', today())
            ->count();

        return [
            'total_invoiced'   => $totalInvoiced,
            'total_collected'  => $totalCollected,
            'total_outstanding'=> $totalInvoiced - $totalCollected,
            'total_expenses'   => $totalExpenses,
            'net_income'       => $totalCollected - $totalExpenses,
            'overdue_invoices' => $overdueCount,
            'collection_rate'  => $totalInvoiced > 0
                ? round(($totalCollected / $totalInvoiced) * 100, 2)
                : 0,
        ];
    }

    // ── Helpers ───────────────────────────────────────────────

    private function generateInvoiceNumber(): string
    {
        return 'INV-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
    }

    private function generateReceiptNumber(): string
    {
        return 'RCP-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
    }

    private function resolveStatus(float $balance, float $paidAmount): string
    {
        if ($balance <= 0)     return 'paid';
        if ($paidAmount > 0)   return 'partial';
        return 'unpaid';
    }
}
