<?php

namespace App\Http\Controllers\Api\V1\Reports;

use App\Http\Controllers\Controller;
use App\Services\Reports\PdfReportService;
use Illuminate\Http\Request;

class PdfReportController extends Controller
{
    public function __construct(private readonly PdfReportService $service) {}

    // GET /api/v1/reports/report-card?student_id=&academic_year_id=
    public function reportCard(Request $request)
    {
        $request->validate([
            'student_id'       => ['required', 'integer', 'exists:students,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
        ]);

        return $this->service->generateReportCard(
            $request->integer('student_id'),
            $request->integer('academic_year_id'),
        );
    }

    // GET /api/v1/reports/fee-receipt/{paymentId}
    public function feeReceipt(int $paymentId)
    {
        return $this->service->generateFeeReceipt($paymentId);
    }

    // GET /api/v1/reports/attendance?class_id=&section_id=&month=2026-02&academic_year_id=
    public function attendanceReport(Request $request)
    {
        $request->validate([
            'class_id'         => ['required', 'integer', 'exists:classes,id'],
            'section_id'       => ['required', 'integer', 'exists:sections,id'],
            'month'            => ['required', 'date_format:Y-m'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
        ]);

        return $this->service->generateClassAttendanceReport(
            $request->integer('class_id'),
            $request->integer('section_id'),
            $request->input('month'),
            $request->integer('academic_year_id'),
        );
    }
}
