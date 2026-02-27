<?php

namespace App\Repositories;

use App\Models\Attendance;
use App\Repositories\Contracts\AttendanceRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceRepository implements AttendanceRepositoryInterface
{
    public function bulkUpsert(array $records): void
    {
        // Upsert — update if exists for same student+date, insert if not
        DB::table('attendances')->upsert(
            $records,
            ['student_id', 'date'],
            ['status', 'arrival_time', 'remarks', 'taken_by', 'updated_at']
        );
    }

    public function getByClassAndDate(int $classId, int $sectionId, string $date): Collection
    {
        return Attendance::with(['student:id,first_name,last_name,student_id,photo'])
            ->where('class_id', $classId)
            ->where('section_id', $sectionId)
            ->whereDate('date', $date)
            ->get();
    }

    public function getStudentMonthly(int $studentId, int $year, int $month): Collection
    {
        return Attendance::where('student_id', $studentId)
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->orderBy('date')
            ->get();
    }

    public function getSummary(int $studentId, int $academicYearId): array
    {
        $counts = Attendance::where('student_id', $studentId)
            ->where('academic_year_id', $academicYearId)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $present = ($counts['present'] ?? 0) + ($counts['late'] ?? 0);
        $absent  = $counts['absent']  ?? 0;
        $total   = array_sum($counts) - ($counts['holiday'] ?? 0);

        return [
            'present'    => $present,
            'absent'     => $absent,
            'late'       => $counts['late']    ?? 0,
            'excused'    => $counts['excused'] ?? 0,
            'holiday'    => $counts['holiday'] ?? 0,
            'total_days' => $total,
            'percentage' => $total > 0
                ? round(($present / $total) * 100, 2)
                : 0,
        ];
    }
}
