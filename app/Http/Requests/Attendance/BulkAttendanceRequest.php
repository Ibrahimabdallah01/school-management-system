<?php

namespace App\Http\Requests\Attendance;

use Illuminate\Foundation\Http\FormRequest;

class BulkAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermissionTo('record-attendance');
    }

    public function rules(): array
    {
        return [
            'class_id'         => ['required', 'integer', 'exists:classes,id'],
            'section_id'       => ['required', 'integer', 'exists:sections,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'date'             => ['required', 'date', 'before_or_equal:today'],
            'attendance'       => ['required', 'array', 'min:1'],
            'attendance.*.student_id' => ['required', 'integer', 'exists:students,id'],
            'attendance.*.status'     => ['required', 'in:present,absent,late,excused,holiday'],
            'attendance.*.arrival_time' => ['nullable', 'date_format:H:i'],
            'attendance.*.remarks'      => ['nullable', 'string', 'max:255'],
        ];
    }
}
