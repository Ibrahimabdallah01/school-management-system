<?php

namespace App\Http\Controllers\Api\V1\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\StoreTeacherRequest;
use App\Http\Requests\Teacher\UpdateTeacherRequest;
use App\Http\Resources\Teacher\TeacherResource;
use App\Models\Teacher;
use App\Services\Teacher\TeacherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TeacherController extends Controller
{
    public function __construct(private readonly TeacherService $service) {}

    // GET /api/v1/teachers
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Teacher::class);

        $teachers = $this->service->paginate(
            filters: $request->only(['search', 'is_active', 'employment_type']),
            perPage: $request->integer('per_page', 20),
        );

        return TeacherResource::collection($teachers);
    }

    // POST /api/v1/teachers
    public function store(StoreTeacherRequest $request): JsonResponse
    {
        $teacher = $this->service->create(
            $request->validated(),
            $request->file('photo'),
        );

        return TeacherResource::make($teacher)
            ->response()
            ->setStatusCode(201);
    }

    // GET /api/v1/teachers/{id}
    public function show(int $id): TeacherResource
    {
        $teacher = $this->service->findById($id);
        $this->authorize('view', $teacher);

        return TeacherResource::make($teacher);
    }

    // PUT /api/v1/teachers/{id}
    public function update(UpdateTeacherRequest $request, int $id): TeacherResource
    {
        $teacher = $this->service->update(
            $id,
            $request->validated(),
            $request->file('photo'),
        );

        return TeacherResource::make($teacher);
    }

    // DELETE /api/v1/teachers/{id}
    public function destroy(int $id): JsonResponse
    {
        $teacher = $this->service->findById($id);
        $this->authorize('delete', $teacher);
        $this->service->delete($id);

        return response()->json(['message' => 'Teacher deleted successfully.']);
    }

    // POST /api/v1/teachers/{id}/assign-class
    public function assignClass(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'class_id'         => ['required', 'integer', 'exists:classes,id'],
            'is_class_teacher' => ['nullable', 'boolean'],
        ]);

        $teacher = $this->service->findById($id);
        $this->service->assignToClass(
            $teacher,
            $request->integer('class_id'),
            $request->boolean('is_class_teacher', false),
        );

        return response()->json(['message' => 'Teacher assigned to class successfully.']);
    }

    // POST /api/v1/teachers/{id}/assign-subject
    public function assignSubject(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'class_id'   => ['required', 'integer', 'exists:classes,id'],
        ]);

        $teacher = $this->service->findById($id);
        $this->service->assignSubject(
            $teacher,
            $request->integer('subject_id'),
            $request->integer('class_id'),
        );

        return response()->json(['message' => 'Subject assigned to teacher successfully.']);
    }
}
