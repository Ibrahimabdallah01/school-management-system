<?php

namespace App\Repositories\Contracts;

use Illuminate\Support\Collection;

interface AttendanceRepositoryInterface
{
    public function bulkUpsert(array $records): void;
    public function getByClassAndDate(int $classId, int $sectionId, string $date): Collection;
    public function getStudentMonthly(int $studentId, int $year, int $month): Collection;
    public function getSummary(int $studentId, int $academicYearId): array;
}
