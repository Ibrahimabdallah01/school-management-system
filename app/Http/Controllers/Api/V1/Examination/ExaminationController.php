<?php

namespace App\Http\Controllers\Api\V1\Examination;

use App\Http\Controllers\Controller;
use App\Http\Requests\Examination\StoreExamRequest;
use App\Http\Requests\Examination\StoreMarksRequest;
use App\Services\Examination\ExaminationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExaminationController extends Controller
{
    public function __construct(private readonly ExaminationService $service) {}

    // GET /api/v1/exams
    public function index(Request $request): JsonResponse
    {
        $exams = $this->service->paginateExams(
            filters: $request->only(['class_id', 'academic_year_id', 'type']),
            perPage: $request->integer('per_page', 20),
        );
        return response()->json($exams);
    }

    // POST /api/v1/exams
    public function store(StoreExamRequest $request): JsonResponse
    {
        $exam = $this->service->createExam($request->validated());
        return response()->json(['data' => $exam], 201);
    }

    // GET /api/v1/exams/{id}
    public function show(int $id): JsonResponse
    {
        return response()->json(['data' => $this->service->findExam($id)]);
    }

    // PUT /api/v1/exams/{id}
    public function update(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'name'        => ['sometimes', 'string', 'max:100'],
            'type'        => ['sometimes', 'in:midterm,final,quiz,assignment,practical'],
            'start_date'  => ['sometimes', 'date'],
            'end_date'    => ['sometimes', 'date', 'after_or_equal:start_date'],
            'description' => ['nullable', 'string'],
        ]);

        $exam = $this->service->updateExam($id, $data);
        return response()->json(['data' => $exam]);
    }

    // DELETE /api/v1/exams/{id}
    public function destroy(int $id): JsonResponse
    {
        $this->service->deleteExam($id);
        return response()->json(['message' => 'Exam deleted successfully.']);
    }

    // POST /api/v1/exams/{id}/publish
    public function publish(int $id): JsonResponse
    {
        $this->authorize('publish', \App\Models\Exam::class);
        $exam = $this->service->publishExam($id);
        return response()->json([
            'message' => 'Exam results published successfully.',
            'data'    => $exam,
        ]);
    }

    // POST /api/v1/exams/marks
    public function saveMarks(StoreMarksRequest $request): JsonResponse
    {
        $this->service->saveMarks(
            $request->validated(),
            $request->user()->id,
        );
        return response()->json(['message' => 'Marks saved successfully.']);
    }

    // GET /api/v1/exams/{id}/results
    public function results(int $id): JsonResponse
    {
        $results = $this->service->getExamResults($id);
        return response()->json([
            'data'  => $results,
            'total' => $results->count(),
        ]);
    }

    // GET /api/v1/exams/report-card?student_id=&academic_year_id=
    public function reportCard(Request $request): JsonResponse
    {
        $request->validate([
            'student_id'       => ['required', 'integer', 'exists:students,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
        ]);

        $report = $this->service->getStudentReportCard(
            $request->integer('student_id'),
            $request->integer('academic_year_id'),
        );

        return response()->json(['data' => $report]);
    }
}
