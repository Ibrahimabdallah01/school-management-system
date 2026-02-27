<?php

namespace App\Http\Controllers\Api\V1\Student;

use App\DTOs\StudentDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StoreStudentRequest;
use App\Http\Requests\Student\UpdateStudentRequest;
use App\Http\Resources\Student\StudentResource;
use App\Services\Student\StudentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StudentController extends Controller
{
    public function __construct(private readonly StudentService $service) {}

    // GET /api/v1/students
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', \App\Models\Student::class);

        $students = $this->service->paginate(
            filters: $request->only([
                'class_id', 'section_id', 'academic_year_id',
                'is_active', 'search',
            ]),
            perPage: $request->integer('per_page', 20),
        );

        return StudentResource::collection($students);
    }

    // POST /api/v1/students
    public function store(StoreStudentRequest $request): JsonResponse
    {
        $student = $this->service->enroll(StudentDTO::fromRequest($request));

        return StudentResource::make($student)
            ->response()
            ->setStatusCode(201);
    }

    // GET /api/v1/students/{id}
    public function show(int $id): StudentResource
    {
        $student = $this->service->findById($id);

        $this->authorize('view', $student);

        return StudentResource::make($student);
    }

    // PUT /api/v1/students/{id}
    public function update(UpdateStudentRequest $request, int $id): StudentResource
{
    $student = $this->service->findById($id);
    $student->update($request->validated());
    return StudentResource::make($student->fresh(['classroom', 'section', 'guardian', 'academicYear']));
}

    // DELETE /api/v1/students/{id}
    public function destroy(int $id): JsonResponse
    {
        $student = $this->service->findById($id);
        $this->authorize('delete', $student);
        $this->service->delete($id);

        return response()->json(['message' => 'Student deleted successfully.']);
    }

    // POST /api/v1/students/promote
    public function promote(Request $request): JsonResponse
    {
        $this->authorize('promote', \App\Models\Student::class);

        $request->validate([
            'student_ids'           => ['required', 'array', 'min:1'],
            'student_ids.*'         => ['integer', 'exists:students,id'],
            'new_class_id'          => ['required', 'integer', 'exists:classes,id'],
            'new_section_id'        => ['required', 'integer', 'exists:sections,id'],
            'new_academic_year_id'  => ['required', 'integer', 'exists:academic_years,id'],
        ]);

        $this->service->promoteStudents(
            $request->input('student_ids'),
            $request->integer('new_class_id'),
            $request->integer('new_section_id'),
            $request->integer('new_academic_year_id'),
        );

        return response()->json(['message' => 'Students promoted successfully.']);
    }
}
