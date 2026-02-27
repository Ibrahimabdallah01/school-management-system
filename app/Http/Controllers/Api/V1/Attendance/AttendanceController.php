<?php

namespace App\Http\Controllers\Api\V1\Attendance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\BulkAttendanceRequest;
use App\Services\Attendance\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $service) {}

    // POST /api/v1/attendance/bulk
    public function recordBulk(BulkAttendanceRequest $request): JsonResponse
    {
        $this->service->recordBulk(
            $request->validated(),
            $request->user()->id,
        );

        return response()->json(['message' => 'Attendance recorded successfully.']);
    }

    // GET /api/v1/attendance?class_id=&section_id=&date=
    public function getByClass(Request $request): JsonResponse
    {
        $request->validate([
            'class_id'   => ['required', 'integer', 'exists:classes,id'],
            'section_id' => ['required', 'integer', 'exists:sections,id'],
            'date'       => ['required', 'date'],
        ]);

        $attendance = $this->service->getClassAttendance(
            $request->integer('class_id'),
            $request->integer('section_id'),
            $request->input('date'),
        );

        return response()->json([
            'data'  => $attendance,
            'date'  => $request->input('date'),
            'total' => $attendance->count(),
            'summary' => [
                'present' => $attendance->where('status', 'present')->count(),
                'absent'  => $attendance->where('status', 'absent')->count(),
                'late'    => $attendance->where('status', 'late')->count(),
                'excused' => $attendance->where('status', 'excused')->count(),
            ],
        ]);
    }

    // GET /api/v1/attendance/student/{id}/monthly?year=&month=
    public function getStudentMonthly(Request $request, int $studentId): JsonResponse
    {
        $request->validate([
            'year'  => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        $records = $this->service->getStudentMonthly(
            $studentId,
            $request->integer('year'),
            $request->integer('month'),
        );

        return response()->json([
            'data'    => $records,
            'student_id' => $studentId,
            'year'    => $request->integer('year'),
            'month'   => $request->integer('month'),
            'total'   => $records->count(),
            'summary' => [
                'present' => $records->where('status', 'present')->count(),
                'absent'  => $records->where('status', 'absent')->count(),
                'late'    => $records->where('status', 'late')->count(),
            ],
        ]);
    }

    // GET /api/v1/attendance/student/{id}/summary?academic_year_id=
    public function getStudentSummary(Request $request, int $studentId): JsonResponse
    {
        $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
        ]);

        $summary = $this->service->getSummary(
            $studentId,
            $request->integer('academic_year_id'),
        );

        return response()->json([
            'data'       => $summary,
            'student_id' => $studentId,
        ]);
    }
}
