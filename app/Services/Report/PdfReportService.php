<?php

namespace App\Services\Reports;

use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\FeeInvoice;
use App\Models\Mark;
use App\Models\Payment;
use App\Models\School;
use App\Models\Student;
use App\Services\Attendance\AttendanceService;
use Barryvdh\DomPDF\Facade\Pdf;

class PdfReportService
{
    public function __construct(
        private readonly AttendanceService $attendanceService
    ) {}

    public function generateReportCard(int $studentId, int $academicYearId): \Illuminate\Http\Response
    {
        $school       = School::findOrFail(app('current_school_id'));
        $student      = Student::with(['classroom', 'section'])->findOrFail($studentId);
        $academicYear = AcademicYear::findOrFail($academicYearId);

        // Get all published exams for this year and class
        $exams = Exam::where('school_id', app('current_school_id'))
            ->where('academic_year_id', $academicYearId)
            ->where('class_id', $student->class_id)
            ->where('is_published', true)
            ->get();

        // Get all marks for this student
        $allMarks = Mark::with(['subject:id,name,code'])
            ->where('student_id', $studentId)
            ->whereIn('exam_id', $exams->pluck('id'))
            ->get();

        // Structure: exams with their marks
        $examData = $exams->map(fn($exam) => [
            'exam'  => $exam->only(['id', 'name', 'type']),
            'marks' => $allMarks->where('exam_id', $exam->id)->map(fn($m) => [
                'subject'        => $m->subject->only(['id', 'name', 'code']),
                'full_marks'     => $m->full_marks,
                'pass_marks'     => $m->pass_marks,
                'marks_obtained' => $m->marks_obtained,
                'grade'          => $m->grade,
                'grade_point'    => $m->grade_point,
                'is_absent'      => $m->is_absent,
            ])->values(),
        ]);

        // Attendance summary
        $attendance = $this->attendanceService->getSummary($studentId, $academicYearId);

        $pdf = Pdf::loadView('pdf.report_card', [
            'school'       => $school,
            'student'      => $student,
            'academicYear' => $academicYear,
            'exams'        => $examData,
            'attendance'   => $attendance,
        ])->setPaper('a4', 'portrait');

        $filename = "report_card_{$student->student_id}_{$academicYear->name}.pdf";

        return $pdf->download($filename);
    }

    public function generateFeeReceipt(int $paymentId): \Illuminate\Http\Response
    {
        $school   = School::findOrFail(app('current_school_id'));
        $payment  = Payment::with(['feeInvoice.feeStructure'])->findOrFail($paymentId);
        $invoice  = $payment->feeInvoice;
        $student  = Student::with(['classroom', 'section'])->findOrFail($payment->student_id);

        $pdf = Pdf::loadView('pdf.fee_receipt', [
            'school'   => $school,
            'payment'  => $payment,
            'invoice'  => $invoice,
            'student'  => $student,
        ])->setPaper('a4', 'portrait');

        $filename = "receipt_{$payment->receipt_number}.pdf";

        return $pdf->download($filename);
    }

    public function generateClassAttendanceReport(
        int $classId, int $sectionId, string $month, int $academicYearId
    ): \Illuminate\Http\Response {
        $school = School::findOrFail(app('current_school_id'));

        [$year, $mon] = explode('-', $month);

        $students = Student::with(['classroom', 'section'])
            ->where('class_id', $classId)
            ->where('section_id', $sectionId)
            ->where('is_active', true)
            ->get();

        $attendanceData = $students->map(function ($student) use ($year, $mon, $academicYearId) {
            $records = $this->attendanceService->getStudentMonthly($student->id, (int)$year, (int)$mon);
            $summary = $this->attendanceService->getSummary($student->id, $academicYearId);
            return [
                'student'  => $student,
                'records'  => $records,
                'summary'  => $summary,
            ];
        });

        $pdf = Pdf::loadView('pdf.attendance_report', [
            'school'     => $school,
            'students'   => $attendanceData,
            'month'      => \Carbon\Carbon::createFromFormat('Y-m', $month)->format('F Y'),
            'class_name' => $students->first()?->classroom?->name ?? 'Class',
            'section'    => $students->first()?->section?->name ?? '',
        ])->setPaper('a4', 'landscape');

        return $pdf->download("attendance_{$month}_class_{$classId}.pdf");
    }
}
