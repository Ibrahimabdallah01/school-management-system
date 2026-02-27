<?php

namespace App\Services\Student;

use App\DTOs\StudentDTO;
use App\Events\Student\StudentEnrolled;
use App\Events\Student\StudentPromoted;
use App\Models\Student;
use App\Models\User;
use App\Repositories\Contracts\StudentRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StudentService
{
    public function __construct(
        private readonly StudentRepositoryInterface $repo,
    ) {}

    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->repo->paginate($filters, $perPage);
    }

    public function findById(int $id): Student
    {
        return $this->repo->findById($id);
    }

    public function enroll(StudentDTO $dto): Student
    {
        return DB::transaction(function () use ($dto) {

            // 1. Create user account
            $user = User::withoutGlobalScopes()->create([
                'school_id' => app('current_school_id'),
                'name'      => "{$dto->firstName} {$dto->lastName}",
                'email'     => $this->uniqueEmail($dto->firstName, $dto->lastName),
                'password'  => Hash::make(Str::random(16)),
            ]);
            $user->assignRole('student');

            // 2. Create student record
            $student = $this->repo->create([
                ...$dto->toArray(),
                'user_id'    => $user->id,
                'student_id' => $this->repo->generateStudentId(),
            ]);

            // 3. Upload photo
            if ($dto->photo) {
                $path = $dto->photo->store("schools/{$student->school_id}/students", 'public');
                $student->update(['photo' => $path]);
            }

            // 4. Create guardian
            if ($dto->guardianFirstName) {
                $student->guardian()->create([
                    'school_id'    => $student->school_id,
                    'first_name'   => $dto->guardianFirstName,
                    'last_name'    => $dto->guardianLastName,
                    'relationship' => $dto->guardianRelationship,
                    'phone'        => $dto->guardianPhone,
                    'email'        => $dto->guardianEmail,
                ]);
            }

            // 5. Fire event
            event(new StudentEnrolled($student));

            return $student->load(['classroom', 'section', 'guardian', 'academicYear']);
        });
    }

    public function update(int $id, array $data): Student
{
    return DB::transaction(function () use ($id, $data) {
        $student = $this->repo->findById($id);
        $student->update($data);

        if (isset($data['photo']) && $data['photo'] instanceof \Illuminate\Http\UploadedFile) {
            if ($student->photo) {
                Storage::disk('public')->delete($student->photo);
            }
            $path = $data['photo']->store("schools/{$student->school_id}/students", 'public');
            $student->update(['photo' => $path]);
        }

        return $student->fresh(['classroom', 'section', 'guardian', 'academicYear']);
    });
}

    public function promoteStudents(array $studentIds, int $classId, int $sectionId, int $yearId): void
    {
        DB::transaction(function () use ($studentIds, $classId, $sectionId, $yearId) {
            Student::whereIn('id', $studentIds)->update([
                'class_id'         => $classId,
                'section_id'       => $sectionId,
                'academic_year_id' => $yearId,
                'is_promoted'      => true,
            ]);

            event(new StudentPromoted($studentIds, $yearId));
        });
    }

    public function delete(int $id): bool
    {
        return $this->repo->delete($id);
    }

    private function uniqueEmail(string $first, string $last): string
    {
        $base  = Str::slug("{$first}.{$last}", '.');
        $email = "{$base}@students.sms";
        $i     = 1;

        while (User::withoutGlobalScopes()->where('email', $email)->exists()) {
            $email = "{$base}.{$i}@students.sms";
            $i++;
        }

        return $email;
    }
}
