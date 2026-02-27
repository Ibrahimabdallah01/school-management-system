<?php

namespace App\Services\Dashboard;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Exam;
use App\Models\Expense;
use App\Models\FeeInvoice;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    private int $schoolId;

    public function __construct()
    {
        $this->schoolId = app('current_school_id');
    }

    public function getSummary(): array
    {
        return Cache::remember("dashboard_summary_{$this->schoolId}", now()->addMinutes(10), function () {
            $currentYear = AcademicYear::where('school_id', $this->schoolId)
                ->where('is_current', true)
                ->first();

            return [
                'totals'          => $this->getTotals($currentYear?->id),
                'attendance_today'=> $this->getAttendanceToday(),
                'finance'         => $this->getFinanceSummary($currentYear?->id),
                'recent_students' => $this->getRecentStudents(),
                'recent_payments' => $this->getRecentPayments(),
                'current_year'    => $currentYear?->only(['id', 'name', 'start_date', 'end_date']),
            ];
        });
    }

    public function getAttendanceStats(int $academicYearId): array
    {
        // Last 7 days attendance rate
        $days = collect(range(6, 0))->map(function ($daysAgo) use ($academicYearId) {
            $date = now()->subDays($daysAgo)->toDateString();

            $total = Attendance::where('school_id', $this->schoolId)
                ->where('academic_year_id', $academicYearId)
                ->whereDate('date', $date)
                ->whereNotIn('status', ['holiday'])
                ->count();

            $present = Attendance::where('school_id', $this->schoolId)
                ->where('academic_year_id', $academicYearId)
                ->whereDate('date', $date)
                ->whereIn('status', ['present', 'late'])
                ->count();

            return [
                'date'       => $date,
                'total'      => $total,
                'present'    => $present,
                'absent'     => $total - $present,
                'percentage' => $total > 0 ? round(($present / $total) * 100, 1) : 0,
            ];
        });

        return [
            'daily'   => $days,
            'today'   => $this->getAttendanceToday(),
        ];
    }

    public function getFinanceStats(int $academicYearId): array
    {
        // Monthly collection for current year
        $monthly = Payment::where('school_id', $this->schoolId)
            ->whereHas('feeInvoice.feeStructure', fn($q) =>
                $q->where('academic_year_id', $academicYearId)
            )
            ->selectRaw('MONTH(payment_date) as month, YEAR(payment_date) as year, SUM(amount) as total')
            ->groupByRaw('YEAR(payment_date), MONTH(payment_date)')
            ->orderByRaw('YEAR(payment_date), MONTH(payment_date)')
            ->get()
            ->map(fn($r) => [
                'month'  => $r->year . '-' . str_pad($r->month, 2, '0', STR_PAD_LEFT),
                'amount' => $r->total,
            ]);

        // Fee collection by type
        $byType = FeeInvoice::where('fee_invoices.school_id', $this->schoolId)
            ->join('fee_structures', 'fee_invoices.fee_structure_id', '=', 'fee_structures.id')
            ->where('fee_structures.academic_year_id', $academicYearId)
            ->selectRaw('fee_structures.fee_type, SUM(fee_invoices.net_amount) as total, SUM(fee_invoices.paid_amount) as collected')
            ->groupBy('fee_structures.fee_type')
            ->get();

        // Expenses by category
        $expenses = Expense::where('school_id', $this->schoolId)
            ->where('status', 'approved')
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->get();

        $totalInvoiced  = FeeInvoice::where('school_id', $this->schoolId)
            ->whereHas('feeStructure', fn($q) => $q->where('academic_year_id', $academicYearId))
            ->sum('net_amount');

        $totalCollected = Payment::where('school_id', $this->schoolId)
            ->whereHas('feeInvoice.feeStructure', fn($q) => $q->where('academic_year_id', $academicYearId))
            ->sum('amount');

        return [
            'monthly_collection' => $monthly,
            'by_fee_type'        => $byType,
            'expenses_by_cat'    => $expenses,
            'total_invoiced'     => $totalInvoiced,
            'total_collected'    => $totalCollected,
            'total_outstanding'  => $totalInvoiced - $totalCollected,
            'collection_rate'    => $totalInvoiced > 0
                ? round(($totalCollected / $totalInvoiced) * 100, 1)
                : 0,
        ];
    }

    public function getStudentStats(): array
    {
        // Students by class
        $byClass = Student::where('students.school_id', $this->schoolId)
            ->join('classes', 'students.class_id', '=', 'classes.id')
            ->selectRaw('classes.name as class_name, COUNT(students.id) as total')
            ->where('students.is_active', true)
            ->groupBy('classes.id', 'classes.name')
            ->orderBy('classes.numeric_name')
            ->get();

        // Students by gender
        $byGender = Student::where('school_id', $this->schoolId)
            ->where('is_active', true)
            ->selectRaw('gender, COUNT(*) as total')
            ->groupBy('gender')
            ->pluck('total', 'gender');

        // New enrollments last 6 months
        $enrollments = Student::where('school_id', $this->schoolId)
            ->selectRaw('MONTH(admission_date) as month, YEAR(admission_date) as year, COUNT(*) as total')
            ->where('admission_date', '>=', now()->subMonths(6))
            ->groupByRaw('YEAR(admission_date), MONTH(admission_date)')
            ->orderByRaw('YEAR(admission_date), MONTH(admission_date)')
            ->get()
            ->map(fn($r) => [
                'month' => $r->year . '-' . str_pad($r->month, 2, '0', STR_PAD_LEFT),
                'total' => $r->total,
            ]);

        return [
            'by_class'    => $byClass,
            'by_gender'   => $byGender,
            'enrollments' => $enrollments,
            'total_active'=> Student::where('school_id', $this->schoolId)->where('is_active', true)->count(),
            'total_all'   => Student::where('school_id', $this->schoolId)->count(),
        ];
    }

    public function getExamStats(int $academicYearId): array
    {
        $exams = Exam::where('school_id', $this->schoolId)
            ->where('academic_year_id', $academicYearId)
            ->withCount('marks')
            ->get();

        // Pass/fail rate per exam
        $passRates = $exams->map(function ($exam) {
            $total  = $exam->marks()->count();
            $passed = $exam->marks()
                ->whereColumn('marks_obtained', '>=', 'pass_marks')
                ->where('is_absent', false)
                ->count();

            return [
                'exam'      => $exam->only(['id', 'name', 'type']),
                'total'     => $total,
                'passed'    => $passed,
                'failed'    => $total - $passed,
                'pass_rate' => $total > 0 ? round(($passed / $total) * 100, 1) : 0,
            ];
        });

        return [
            'total_exams'    => $exams->count(),
            'published'      => $exams->where('is_published', true)->count(),
            'upcoming'       => $exams->where('start_date', '>=', today())->count(),
            'pass_rates'     => $passRates,
        ];
    }

    // ── Private helpers ───────────────────────────────────────

    private function getTotals(?int $academicYearId): array
    {
        return [
            'students'  => Student::where('school_id', $this->schoolId)->where('is_active', true)->count(),
            'teachers'  => Teacher::where('school_id', $this->schoolId)->where('is_active', true)->count(),
            'users'     => User::withoutGlobalScopes()->where('school_id', $this->schoolId)->count(),
            'exams'     => $academicYearId
                ? Exam::where('school_id', $this->schoolId)->where('academic_year_id', $academicYearId)->count()
                : 0,
            'overdue_invoices' => FeeInvoice::where('school_id', $this->schoolId)
                ->where('status', 'unpaid')
                ->where('due_date', '<', today())
                ->count(),
        ];
    }

    private function getAttendanceToday(): array
    {
        $today = today()->toDateString();

        $total   = Attendance::where('school_id', $this->schoolId)->whereDate('date', $today)->count();
        $present = Attendance::where('school_id', $this->schoolId)->whereDate('date', $today)
            ->whereIn('status', ['present', 'late'])->count();
        $absent  = Attendance::where('school_id', $this->schoolId)->whereDate('date', $today)
            ->where('status', 'absent')->count();

        return [
            'date'       => $today,
            'total'      => $total,
            'present'    => $present,
            'absent'     => $absent,
            'late'       => Attendance::where('school_id', $this->schoolId)
                ->whereDate('date', $today)->where('status', 'late')->count(),
            'percentage' => $total > 0 ? round(($present / $total) * 100, 1) : 0,
        ];
    }

    private function getFinanceSummary(?int $academicYearId): array
    {
        if (!$academicYearId) return [];

        $collected = Payment::where('school_id', $this->schoolId)
            ->whereHas('feeInvoice.feeStructure', fn($q) => $q->where('academic_year_id', $academicYearId))
            ->sum('amount');

        $invoiced = FeeInvoice::where('school_id', $this->schoolId)
            ->whereHas('feeStructure', fn($q) => $q->where('academic_year_id', $academicYearId))
            ->sum('net_amount');

        return [
            'collected'       => $collected,
            'invoiced'        => $invoiced,
            'outstanding'     => $invoiced - $collected,
            'collection_rate' => $invoiced > 0 ? round(($collected / $invoiced) * 100, 1) : 0,
        ];
    }

    private function getRecentStudents(): \Illuminate\Database\Eloquent\Collection
    {
        return Student::where('school_id', $this->schoolId)
            ->with(['classroom:id,name', 'section:id,name'])
            ->latest()
            ->limit(5)
            ->get(['id', 'first_name', 'last_name', 'student_id', 'class_id', 'section_id', 'created_at']);
    }

    private function getRecentPayments(): \Illuminate\Database\Eloquent\Collection
    {
        return Payment::where('school_id', $this->schoolId)
            ->with(['student:id,first_name,last_name,student_id'])
            ->latest('payment_date')
            ->limit(5)
            ->get(['id', 'student_id', 'amount', 'payment_method', 'receipt_number', 'payment_date']);
    }
}
