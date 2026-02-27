<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\RecordPaymentRequest;
use App\Http\Requests\Finance\StoreFeeStructureRequest;
use App\Services\Finance\FinanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinanceController extends Controller
{
    public function __construct(private readonly FinanceService $service) {}

    // ── Fee Structures ────────────────────────────────────────

    // GET /api/v1/finance/fee-structures
    public function feeStructures(Request $request): JsonResponse
    {
        $data = $this->service->paginateFeeStructures(
            $request->only(['academic_year_id', 'class_id', 'fee_type'])
        );
        return response()->json($data);
    }

    // POST /api/v1/finance/fee-structures
    public function storeFeeStructure(StoreFeeStructureRequest $request): JsonResponse
    {
        $fee = $this->service->createFeeStructure($request->validated());
        return response()->json(['data' => $fee], 201);
    }

    // PUT /api/v1/finance/fee-structures/{id}
    public function updateFeeStructure(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'name'        => ['sometimes', 'string', 'max:100'],
            'amount'      => ['sometimes', 'numeric', 'min:0'],
            'due_date'    => ['sometimes', 'date'],
            'description' => ['nullable', 'string'],
            'is_active'   => ['nullable', 'boolean'],
        ]);
        $fee = $this->service->updateFeeStructure($id, $data);
        return response()->json(['data' => $fee]);
    }

    // DELETE /api/v1/finance/fee-structures/{id}
    public function deleteFeeStructure(int $id): JsonResponse
    {
        $this->service->deleteFeeStructure($id);
        return response()->json(['message' => 'Fee structure deleted successfully.']);
    }

    // ── Invoices ──────────────────────────────────────────────

    // POST /api/v1/finance/invoices/generate
    public function generateInvoices(Request $request): JsonResponse
    {
        $request->validate([
            'fee_structure_id' => ['required', 'integer', 'exists:fee_structures,id'],
            'class_id'         => ['nullable', 'integer', 'exists:classes,id'],
        ]);

        $count = $this->service->generateInvoices(
            $request->integer('fee_structure_id'),
            $request->input('class_id'),
        );

        return response()->json([
            'message' => "{$count} invoice(s) generated successfully.",
            'count'   => $count,
        ]);
    }

    // GET /api/v1/finance/invoices/student/{id}
    public function studentInvoices(int $studentId): JsonResponse
    {
        $invoices = $this->service->getStudentInvoices($studentId);
        return response()->json(['data' => $invoices]);
    }

    // POST /api/v1/finance/invoices/{id}/discount
    public function applyDiscount(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'discount' => ['required', 'numeric', 'min:0'],
            'reason'   => ['required', 'string', 'max:255'],
        ]);

        $invoice = $this->service->applyDiscount(
            $id,
            $request->input('discount'),
            $request->input('reason'),
        );

        return response()->json(['data' => $invoice]);
    }

    // ── Payments ──────────────────────────────────────────────

    // POST /api/v1/finance/payments
    public function recordPayment(RecordPaymentRequest $request): JsonResponse
    {
        $payment = $this->service->recordPayment(
            $request->validated(),
            $request->user()->id,
        );

        return response()->json([
            'message' => 'Payment recorded successfully.',
            'data'    => $payment,
        ], 201);
    }

    // GET /api/v1/finance/payments/student/{id}
    public function studentPayments(int $studentId): JsonResponse
    {
        $payments = $this->service->getPaymentHistory($studentId);
        return response()->json(['data' => $payments]);
    }

    // ── Expenses ──────────────────────────────────────────────

    // GET /api/v1/finance/expenses
    public function expenses(Request $request): JsonResponse
    {
        $data = $this->service->paginateExpenses(
            $request->only(['category', 'status', 'from_date', 'to_date'])
        );
        return response()->json($data);
    }

    // POST /api/v1/finance/expenses
    public function storeExpense(Request $request): JsonResponse
    {
        $data = $request->validate([
            'category'     => ['required', 'string', 'max:100'],
            'title'        => ['required', 'string', 'max:255'],
            'description'  => ['nullable', 'string'],
            'amount'       => ['required', 'numeric', 'min:0'],
            'expense_date' => ['required', 'date'],
            'reference'    => ['nullable', 'string', 'max:100'],
        ]);

        $expense = $this->service->createExpense($data, $request->user()->id);
        return response()->json(['data' => $expense], 201);
    }

    // POST /api/v1/finance/expenses/{id}/approve
    public function approveExpense(int $id, Request $request): JsonResponse
    {
        $expense = $this->service->approveExpense($id, $request->user()->id);
        return response()->json([
            'message' => 'Expense approved successfully.',
            'data'    => $expense,
        ]);
    }

    // ── Summary ───────────────────────────────────────────────

    // GET /api/v1/finance/summary?academic_year_id=
    public function summary(Request $request): JsonResponse
    {
        $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
        ]);

        $summary = $this->service->getSummary($request->integer('academic_year_id'));
        return response()->json(['data' => $summary]);
    }
}
