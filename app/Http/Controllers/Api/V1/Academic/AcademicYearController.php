<?php

namespace App\Http\Controllers\Api\V1\Academic;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AcademicYearController extends Controller
{
    // GET /api/v1/academic-years
    public function index(): JsonResponse
    {
        $years = AcademicYear::orderByDesc('start_date')->get();
        return response()->json(['data' => $years]);
    }

    // POST /api/v1/academic-years
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:50'],
            'start_date'  => ['required', 'date'],
            'end_date'    => ['required', 'date', 'after:start_date'],
            'is_current'  => ['nullable', 'boolean'],
            'description' => ['nullable', 'string'],
        ]);

        if (!empty($data['is_current'])) {
            AcademicYear::where('school_id', app('current_school_id'))
                ->update(['is_current' => false]);
        }

        $year = AcademicYear::create([
            'school_id'   => app('current_school_id'),
            ...$data,
        ]);

        return response()->json(['data' => $year], 201);
    }

    // GET /api/v1/academic-years/{id}
    public function show(int $id): JsonResponse
    {
        $year = AcademicYear::with(['classes'])->findOrFail($id);
        return response()->json(['data' => $year]);
    }

    // PUT /api/v1/academic-years/{id}
    public function update(Request $request, int $id): JsonResponse
    {
        $year = AcademicYear::findOrFail($id);

        $data = $request->validate([
            'name'        => ['sometimes', 'string', 'max:50'],
            'start_date'  => ['sometimes', 'date'],
            'end_date'    => ['sometimes', 'date', 'after:start_date'],
            'is_current'  => ['nullable', 'boolean'],
            'description' => ['nullable', 'string'],
        ]);

        if (!empty($data['is_current'])) {
            AcademicYear::where('school_id', app('current_school_id'))
                ->where('id', '!=', $id)
                ->update(['is_current' => false]);
        }

        $year->update($data);
        return response()->json(['data' => $year]);
    }

    // DELETE /api/v1/academic-years/{id}
    public function destroy(int $id): JsonResponse
    {
        $year = AcademicYear::findOrFail($id);

        if ($year->is_current) {
            return response()->json(['message' => 'Cannot delete the current academic year.'], 422);
        }

        $year->delete();
        return response()->json(['message' => 'Academic year deleted successfully.']);
    }
}
