<?php

namespace App\Http\Controllers\Api\V1\Academic;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    // GET /api/v1/subjects
    public function index(Request $request): JsonResponse
    {
        $subjects = Subject::when($request->input('search'), fn($q, $v) => $q->search($v))
            ->when($request->input('class_id'), fn($q, $v) =>
                $q->whereHas('classes', fn($q) => $q->where('classes.id', $v))
            )
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $subjects]);
    }

    // POST /api/v1/subjects
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'         => ['required', 'string', 'max:100'],
            'code'         => ['required', 'string', 'max:20'],
            'type'         => ['nullable', 'in:theory,practical,both'],
            'full_marks'   => ['nullable', 'integer', 'min:1'],
            'pass_marks'   => ['nullable', 'integer', 'min:0'],
            'credit_hours' => ['nullable', 'numeric', 'min:0'],
            'is_optional'  => ['nullable', 'boolean'],
            'description'  => ['nullable', 'string'],
        ]);

        $subject = Subject::create([
            'school_id' => app('current_school_id'),
            ...$data,
        ]);

        return response()->json(['data' => $subject], 201);
    }

    // GET /api/v1/subjects/{id}
    public function show(int $id): JsonResponse
    {
        $subject = Subject::with(['classes:id,name', 'teachers:id,first_name,last_name'])
            ->findOrFail($id);

        return response()->json(['data' => $subject]);
    }

    // PUT /api/v1/subjects/{id}
    public function update(Request $request, int $id): JsonResponse
    {
        $subject = Subject::findOrFail($id);

        $data = $request->validate([
            'name'         => ['sometimes', 'string', 'max:100'],
            'code'         => ['sometimes', 'string', 'max:20'],
            'type'         => ['nullable', 'in:theory,practical,both'],
            'full_marks'   => ['nullable', 'integer', 'min:1'],
            'pass_marks'   => ['nullable', 'integer', 'min:0'],
            'credit_hours' => ['nullable', 'numeric', 'min:0'],
            'is_optional'  => ['nullable', 'boolean'],
            'description'  => ['nullable', 'string'],
        ]);

        $subject->update($data);
        return response()->json(['data' => $subject]);
    }

    // DELETE /api/v1/subjects/{id}
    public function destroy(int $id): JsonResponse
    {
        $subject = Subject::findOrFail($id);
        $subject->delete();
        return response()->json(['message' => 'Subject deleted successfully.']);
    }

    // POST /api/v1/subjects/{id}/assign-class
    public function assignToClass(Request $request, int $id): JsonResponse
    {
        $subject = Subject::findOrFail($id);

        $request->validate([
            'class_id'     => ['required', 'integer', 'exists:classes,id'],
            'full_marks'   => ['nullable', 'integer'],
            'pass_marks'   => ['nullable', 'integer'],
            'credit_hours' => ['nullable', 'numeric'],
        ]);

        $subject->classes()->syncWithoutDetaching([
            $request->integer('class_id') => [
                'full_marks'   => $request->input('full_marks'),
                'pass_marks'   => $request->input('pass_marks'),
                'credit_hours' => $request->input('credit_hours'),
            ],
        ]);

        return response()->json(['message' => 'Subject assigned to class successfully.']);
    }
}
