<?php

namespace App\Services\Teacher;

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TeacherService
{
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return Teacher::with(['user:id,email'])
            ->when($filters['search']          ?? null, fn($q, $v) => $q->search($v))
            ->when(isset($filters['is_active']),        fn($q)     => $q->active())
            ->when($filters['employment_type'] ?? null, fn($q, $v) =>
                $q->where('employment_type', $v)
            )
            ->latest()
            ->paginate($perPage);
    }

    public function findById(int $id): Teacher
    {
        return Teacher::with(['user:id,email', 'classes', 'subjects'])
            ->findOrFail($id);
    }

    public function create(array $data, ?object $photo = null): Teacher
    {
        return DB::transaction(function () use ($data, $photo) {

            // 1. Create user account
            $user = User::withoutGlobalScopes()->create([
                'school_id' => app('current_school_id'),
                'name'      => "{$data['first_name']} {$data['last_name']}",
                'email'     => $data['email'],
                'password'  => Hash::make($data['password'] ?? Str::random(16)),
            ]);
            $user->assignRole('teacher');

            // 2. Generate employee ID
            $employeeId = $this->generateEmployeeId();

            // 3. Create teacher record
            $teacher = Teacher::create([
                'school_id'        => app('current_school_id'),
                'user_id'          => $user->id,
                'employee_id'      => $employeeId,
                'first_name'       => $data['first_name'],
                'last_name'        => $data['last_name'],
                'gender'           => $data['gender'],
                'date_of_birth'    => $data['date_of_birth'] ?? null,
                'phone'            => $data['phone'] ?? null,
                'phone_alt'        => $data['phone_alt'] ?? null,
                'qualification'    => $data['qualification'] ?? null,
                'specialization'   => $data['specialization'] ?? null,
                'experience_years' => $data['experience_years'] ?? null,
                'joining_date'     => $data['joining_date'],
                'employment_type'  => $data['employment_type'] ?? 'full_time',
                'salary_amount'    => $data['salary_amount'] ?? 0,
                'salary_type'      => $data['salary_type'] ?? 'monthly',
            ]);

            // 4. Upload photo
            if ($photo) {
                $path = $photo->store("schools/{$teacher->school_id}/teachers", 'public');
                $teacher->update(['photo' => $path]);
            }

            return $teacher->load(['user:id,email']);
        });
    }

    public function update(int $id, array $data, ?object $photo = null): Teacher
    {
        return DB::transaction(function () use ($id, $data, $photo) {
            $teacher = $this->findById($id);

            $teacher->update(array_filter([
                'first_name'       => $data['first_name']       ?? null,
                'last_name'        => $data['last_name']        ?? null,
                'gender'           => $data['gender']           ?? null,
                'date_of_birth'    => $data['date_of_birth']    ?? null,
                'phone'            => $data['phone']            ?? null,
                'phone_alt'        => $data['phone_alt']        ?? null,
                'qualification'    => $data['qualification']    ?? null,
                'specialization'   => $data['specialization']   ?? null,
                'experience_years' => $data['experience_years'] ?? null,
                'joining_date'     => $data['joining_date']     ?? null,
                'employment_type'  => $data['employment_type']  ?? null,
                'salary_amount'    => $data['salary_amount']    ?? null,
                'salary_type'      => $data['salary_type']      ?? null,
                'is_active'        => $data['is_active']        ?? null,
            ], fn($v) => !is_null($v)));

            if ($photo) {
                if ($teacher->photo) {
                    Storage::disk('public')->delete($teacher->photo);
                }
                $path = $photo->store("schools/{$teacher->school_id}/teachers", 'public');
                $teacher->update(['photo' => $path]);
            }

            return $teacher->fresh(['user:id,email', 'classes', 'subjects']);
        });
    }

    public function delete(int $id): bool
    {
        $teacher = $this->findById($id);
        if ($teacher->photo) {
            Storage::disk('public')->delete($teacher->photo);
        }
        return (bool) $teacher->delete();
    }

    public function assignToClass(Teacher $teacher, int $classId, bool $isClassTeacher = false): void
    {
        $teacher->classes()->syncWithoutDetaching([
            $classId => ['is_class_teacher' => $isClassTeacher],
        ]);
    }

    public function assignSubject(Teacher $teacher, int $subjectId, int $classId): void
    {
        $teacher->subjects()->syncWithoutDetaching([
            $subjectId => ['class_id' => $classId],
        ]);
    }

    private function generateEmployeeId(): string
    {
        $prefix = 'EMP' . now()->format('Y');

        $last = Teacher::withoutGlobalScopes()
            ->where('employee_id', 'like', "{$prefix}%")
            ->orderByDesc('employee_id')
            ->value('employee_id');

        $next = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix . str_pad($next, 4, '0', STR_PAD_LEFT);
    }
}
