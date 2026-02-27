<?php

namespace App\Http\Requests\Examination;

use Illuminate\Foundation\Http\FormRequest;

class StoreMarksRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermissionTo('enter-marks');
    }

    public function rules(): array
    {
        return [
            'exam_id'    => ['required', 'integer', 'exists:exams,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'marks'      => ['required', 'array', 'min:1'],
            'marks.*.student_id'     => ['required', 'integer', 'exists:students,id'],
            'marks.*.marks_obtained' => ['required', 'numeric', 'min:0'],
            'marks.*.is_absent'      => ['nullable', 'boolean'],
            'marks.*.remarks'        => ['nullable', 'string', 'max:255'],
        ];
    }
}
