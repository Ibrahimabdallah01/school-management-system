<?php

namespace App\Repositories;

use App\Models\Student;
use App\Repositories\Contracts\StudentRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class StudentRepository implements StudentRepositoryInterface
{
    public function __construct(private readonly Student $model) {}

    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->model
            ->with([
                'classroom:id,name',
                'section:id,name',
                'guardian:id,student_id,first_name,last_name,phone',
                'academicYear:id,name',
            ])
            ->when($filters['class_id']         ?? null, fn($q, $v) => $q->inClass($v))
            ->when($filters['section_id']        ?? null, fn($q, $v) => $q->inSection($v))
            ->when($filters['academic_year_id']  ?? null, fn($q, $v) => $q->inAcademicYear($v))
            ->when(isset($filters['is_active']),          fn($q)     => $q->active())
            ->when($filters['search']            ?? null, fn($q, $v) => $q->search($v))
            ->latest()
            ->paginate($perPage);
    }

    public function findById(int $id): Student
    {
        return $this->model
            ->with(['user:id,email', 'classroom', 'section', 'guardian', 'academicYear'])
            ->findOrFail($id);
    }

    public function create(array $data): Student
    {
        return $this->model->create($data);
    }

    public function update(int $id, array $data): Student
    {
        $student = $this->findById($id);
        $student->update($data);
        return $student->fresh(['classroom', 'section', 'guardian']);
    }

    public function delete(int $id): bool
    {
        return (bool) $this->findById($id)->delete();
    }

    public function getByClass(int $classId, ?int $sectionId = null): Collection
    {
        return $this->model
            ->with(['section:id,name'])
            ->active()
            ->inClass($classId)
            ->when($sectionId, fn($q) => $q->inSection($sectionId))
            ->orderBy('first_name')
            ->get();
    }

    public function generateStudentId(): string
    {
        $prefix = 'STU' . now()->format('Y');

        $last = $this->model
            ->withoutGlobalScopes()
            ->where('student_id', 'like', "{$prefix}%")
            ->orderByDesc('student_id')
            ->value('student_id');

        $next = $last ? ((int) substr($last, -5)) + 1 : 1;

        return $prefix . str_pad($next, 5, '0', STR_PAD_LEFT);
    }
}
