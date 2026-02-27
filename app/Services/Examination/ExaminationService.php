<?php

namespace App\Services\Examination;

use App\Models\Exam;
use App\Models\GradeConfiguration;
use App\Models\Mark;
use App\Models\Subject;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ExaminationService
{
    public function paginateExams(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return Exam::with(['classroom:id,name', 'academicYear:id,name'])
            ->when($filters['class_id']         ?? null, fn($q, $v) => $q->where('class_id', $v))
            ->when($filters['academic_year_id'] ?? null, fn($q, $v) => $q->where('academic_year_id', $v))
            ->when($filters['type']             ?? null, fn($q, $v) => $q->where('type', $v))
            ->latest()
            ->paginate($perPage);
    }

    public function findExam(int $id): Exam
    {
        return Exam::with(['classroom', 'academicYear'])->findOrFail($id);
    }

    public function createExam(array $data): Exam
    {
        return Exam::create([
            'school_id' => app('current_school_id'),
            ...$data,
        ]);
    }

    public function updateExam(int $id, array $data): Exam
    {
        $exam = $this->findExam($id);
        $exam->update($data);
        return $exam->fresh(['classroom', 'academicYear']);
    }

    public function deleteExam(int $id): bool
    {
        return (bool) $this->findExam($id)->delete();
    }

    public function publishExam(int $id): Exam
    {
        $exam = $this->findExam($id);
        $exam->update([
            'is_published' => true,
            'published_at' => now(),
        ]);
        return $exam;
    }

    public function saveMarks(array $data, int $enteredByUserId): void
    {
        DB::transaction(function () use ($data, $enteredByUserId) {
            $exam    = Exam::findOrFail($data['exam_id']);
            $subject = Subject::findOrFail($data['subject_id']);

            // Get grade config for this school
            $grades = GradeConfiguration::where('school_id', app('current_school_id'))
                ->orderByDesc('min_marks')
                ->get();

            $now = now()->toDateTimeString();

            $records = collect($data['marks'])->map(function ($row) use (
                $exam, $subject, $grades, $enteredByUserId, $now
            ) {
                $marksObtained = $row['is_absent'] ?? false ? 0 : $row['marks_obtained'];
                $gradeInfo     = $this->resolveGrade($marksObtained, $grades);

                return [
                    'school_id'      => app('current_school_id'),
                    'exam_id'        => $exam->id,
                    'student_id'     => $row['student_id'],
                    'subject_id'     => $subject->id,
                    'marks_obtained' => $marksObtained,
                    'full_marks'     => $subject->full_marks,
                    'pass_marks'     => $subject->pass_marks,
                    'grade'          => $gradeInfo['grade'],
                    'grade_point'    => $gradeInfo['grade_point'],
                    'is_absent'      => $row['is_absent'] ?? false,
                    'remarks'        => $row['remarks'] ?? null,
                    'entered_by'     => $enteredByUserId,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ];
            })->toArray();

            DB::table('marks')->upsert(
                $records,
                ['exam_id', 'student_id', 'subject_id'],
                ['marks_obtained', 'grade', 'grade_point', 'is_absent', 'remarks', 'updated_at']
            );
        });
    }

    public function getExamResults(int $examId): Collection
    {
        return Mark::with([
            'student:id,first_name,last_name,student_id',
            'subject:id,name,code',
        ])
        ->where('exam_id', $examId)
        ->get()
        ->groupBy('student_id')
        ->map(function ($studentMarks) {
            $student    = $studentMarks->first()->student;
            $totalObt   = $studentMarks->sum('marks_obtained');
            $totalFull  = $studentMarks->sum('full_marks');
            $percentage = $totalFull > 0
                ? round(($totalObt / $totalFull) * 100, 2)
                : 0;
            $gpa = $studentMarks->avg('grade_point');

            return [
                'student'    => $student,
                'subjects'   => $studentMarks->map(fn($m) => [
                    'subject'        => $m->subject,
                    'marks_obtained' => $m->marks_obtained,
                    'full_marks'     => $m->full_marks,
                    'pass_marks'     => $m->pass_marks,
                    'grade'          => $m->grade,
                    'grade_point'    => $m->grade_point,
                    'is_absent'      => $m->is_absent,
                    'passed'         => !$m->is_absent && $m->marks_obtained >= $m->pass_marks,
                ]),
                'total_marks'   => $totalObt,
                'full_marks'    => $totalFull,
                'percentage'    => $percentage,
                'gpa'           => round($gpa, 2),
                'passed'        => $studentMarks->every(fn($m) =>
                    !$m->is_absent && $m->marks_obtained >= $m->pass_marks
                ),
            ];
        })
        ->sortByDesc('percentage')
        ->values();
    }

    public function getStudentReportCard(int $studentId, int $academicYearId): array
    {
        $exams = Exam::where('academic_year_id', $academicYearId)
            ->where('is_published', true)
            ->get();

        $marks = Mark::with(['subject:id,name,code', 'exam:id,name,type'])
            ->where('student_id', $studentId)
            ->whereIn('exam_id', $exams->pluck('id'))
            ->get();

        return [
            'student_id'      => $studentId,
            'academic_year_id'=> $academicYearId,
            'exams'           => $exams->map(fn($exam) => [
                'exam'    => $exam->only(['id', 'name', 'type']),
                'marks'   => $marks->where('exam_id', $exam->id)->map(fn($m) => [
                    'subject'        => $m->subject,
                    'marks_obtained' => $m->marks_obtained,
                    'full_marks'     => $m->full_marks,
                    'grade'          => $m->grade,
                    'grade_point'    => $m->grade_point,
                    'is_absent'      => $m->is_absent,
                ])->values(),
            ]),
        ];
    }

    private function resolveGrade(float $marks, Collection $grades): array
    {
        foreach ($grades as $grade) {
            if ($marks >= $grade->min_marks && $marks <= $grade->max_marks) {
                return [
                    'grade'       => $grade->grade,
                    'grade_point' => $grade->grade_point,
                ];
            }
        }
        return ['grade' => 'F', 'grade_point' => 0.0];
    }
}
