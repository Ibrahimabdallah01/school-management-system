<?php

namespace App\Http\Controllers\Api\V1\Academic;

use App\Http\Controllers\Controller;
use App\Models\ClassRoom;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClassRoomController extends Controller
{
    // GET /api/v1/classes
    public function index(Request $request): JsonResponse
    {
        $classes = ClassRoom::with(['sections', 'academicYear:id,name'])
            ->when($request->input('academic_year_id'), fn($q, $v) =>
                $q->where('academic_year_id', $v)
            )
            ->orderBy('numeric_name')
            ->get();

        return response()->json(['data' => $classes]);
    }

    // POST /api/v1/classes
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'             => ['required', 'string', 'max:100'],
            'numeric_name'     => ['nullable', 'integer'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'capacity'         => ['nullable', 'integer', 'min:1'],
            'description'      => ['nullable', 'string'],
        ]);

        $class = ClassRoom::create([
            'school_id' => app('current_school_id'),
            ...$data,
        ]);

        return response()->json(['data' => $class->load('sections')], 201);
    }

    // GET /api/v1/classes/{id}
    public function show(int $id): JsonResponse
    {
        $class = ClassRoom::with([
            'sections',
            'academicYear:id,name',
            'subjects',
            'teachers:id,first_name,last_name,employee_id',
        ])->findOrFail($id);

        return response()->json(['data' => $class]);
    }

    // PUT /api/v1/classes/{id}
    public function update(Request $request, int $id): JsonResponse
    {
        $class = ClassRoom::findOrFail($id);

        $data = $request->validate([
            'name'         => ['sometimes', 'string', 'max:100'],
            'numeric_name' => ['nullable', 'integer'],
            'capacity'     => ['nullable', 'integer', 'min:1'],
            'description'  => ['nullable', 'string'],
        ]);

        $class->update($data);
        return response()->json(['data' => $class->fresh('sections')]);
    }

    // DELETE /api/v1/classes/{id}
    public function destroy(int $id): JsonResponse
    {
        $class = ClassRoom::findOrFail($id);

        if ($class->students()->count() > 0) {
            return response()->json([
                'message' => 'Cannot delete class with enrolled students.',
            ], 422);
        }

        $class->delete();
        return response()->json(['message' => 'Class deleted successfully.']);
    }
}
