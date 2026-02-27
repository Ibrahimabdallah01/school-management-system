<?php

namespace App\Services\Attendance;

use App\Models\Teacher;
use App\Repositories\Contracts\AttendanceRepositoryInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class AttendanceService
{
    public function __construct(
        private readonly AttendanceRepositoryInterface $repo,
    ) {}

    public function recordBulk(array $data, int $takenByUserId): void
    {
        $teacher = Teacher::where('user_id', $takenByUserId)->first();

        $now = now()->toDateTimeString();

        $records = collect($data['attendance'])->map(fn($row) => [
            'school_id'        => app('current_school_id'),
            'student_id'       => $row['student_id'],
            'class_id'         => $data['class_id'],
            'section_id'       => $data['section_id'],
            'academic_year_id' => $data['academic_year_id'],
            'taken_by'         => $teacher?->id ?? 1,
            'date'             => $data['date'],
            'status'           => $row['status'],
            'arrival_time'     => $row['arrival_time'] ?? null,
            'remarks'          => $row['remarks']      ?? null,
            'created_at'       => $now,
            'updated_at'       => $now,
        ])->toArray();

        $this->repo->bulkUpsert($records);

        // Clear cached summaries for affected students
        foreach ($data['attendance'] as $row) {
            Cache::forget("attendance_summary_{$row['student_id']}_{$data['academic_year_id']}");
        }
    }

    public function getClassAttendance(int $classId, int $sectionId, string $date): Collection
    {
        return $this->repo->getByClassAndDate($classId, $sectionId, $date);
    }

    public function getStudentMonthly(int $studentId, int $year, int $month): Collection
    {
        return $this->repo->getStudentMonthly($studentId, $year, $month);
    }

    public function getSummary(int $studentId, int $academicYearId): array
    {
        $cacheKey = "attendance_summary_{$studentId}_{$academicYearId}";

        return Cache::remember($cacheKey, now()->addDay(), function () use ($studentId, $academicYearId) {
            return $this->repo->getSummary($studentId, $academicYearId);
        });
    }
}
