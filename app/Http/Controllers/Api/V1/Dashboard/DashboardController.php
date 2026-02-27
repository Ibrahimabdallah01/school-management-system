<?php

namespace App\Http\Controllers\Api\V1\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $service) {}

    // GET /api/v1/dashboard
    // Main dashboard — totals, today attendance, finance snapshot, recent activity
    public function index(): JsonResponse
    {
        $data = $this->service->getSummary();

        return response()->json([
            'data'      => $data,
            'generated' => now()->toDateTimeString(),
        ]);
    }

    // GET /api/v1/dashboard/attendance?academic_year_id=
    // Last 7 days attendance chart data
    public function attendance(Request $request): JsonResponse
    {
        $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
        ]);

        $data = $this->service->getAttendanceStats(
            $request->integer('academic_year_id')
        );

        return response()->json(['data' => $data]);
    }

    // GET /api/v1/dashboard/finance?academic_year_id=
    // Monthly collection chart, fee type breakdown, expense categories
    public function finance(Request $request): JsonResponse
    {
        $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
        ]);

        $data = $this->service->getFinanceStats(
            $request->integer('academic_year_id')
        );

        return response()->json(['data' => $data]);
    }

    // GET /api/v1/dashboard/students
    // Students by class, gender breakdown, enrollment trend
    public function students(): JsonResponse
    {
        $data = $this->service->getStudentStats();
        return response()->json(['data' => $data]);
    }

    // GET /api/v1/dashboard/exams?academic_year_id=
    // Exam count, pass rates per exam
    public function exams(Request $request): JsonResponse
    {
        $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
        ]);

        $data = $this->service->getExamStats(
            $request->integer('academic_year_id')
        );

        return response()->json(['data' => $data]);
    }
}
