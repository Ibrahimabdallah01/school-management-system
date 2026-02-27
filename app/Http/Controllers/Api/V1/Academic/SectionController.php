<?php

namespace App\Http\Controllers\Api\V1\Academic;

use App\Http\Controllers\Controller;
use App\Models\Section;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SectionController extends Controller
{
    // GET /api/v1/sections?class_id=
    public function index(Request $request): JsonResponse
    {
        $sections = Section::with(['classroom:id,name'])
            ->when($request->input('class_id'), fn($q, $v) =>
                $q->where('class_id', $v)
            )
            ->get();

        return response()->json(['data' => $sections]);
    }

    // POST /api/v1/sections
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'class_id'    => ['required', 'integer', 'exists:classes,id'],
            'name'        => ['required', 'string', 'max:50'],
            'capacity'    => ['nullable', 'integer', 'min:1'],
            'room_number' => ['nullable', 'string', 'max:20'],
        ]);

        $section = Section::create([
            'school_id' => app('current_school_id'),
            ...$data,
        ]);

        return response()->json(['data' => $section], 201);
    }

    // GET /api/v1/sections/{id}
    public function show(int $id): JsonResponse
    {
        $section = Section::with([
            'classroom:id,name',
            'students:id,first_name,last_name,student_id,section_id',
        ])->findOrFail($id);

        return response()->json(['data' => $section]);
    }

    // PUT /api/v1/sections/{id}
    public function update(Request $request, int $id): JsonResponse
    {
        $section = Section::findOrFail($id);

        $data = $request->validate([
            'name'        => ['sometimes', 'string', 'max:50'],
            'capacity'    => ['nullable', 'integer', 'min:1'],
            'room_number' => ['nullable', 'string', 'max:20'],
        ]);

        $section->update($data);
        return response()->json(['data' => $section]);
    }

    // DELETE /api/v1/sections/{id}
    public function destroy(int $id): JsonResponse
    {
        $section = Section::findOrFail($id);

        if ($section->students()->count() > 0) {
            return response()->json([
                'message' => 'Cannot delete section with enrolled students.',
            ], 422);
        }

        $section->delete();
        return response()->json(['message' => 'Section deleted successfully.']);
    }
}
