<?php

namespace App\Http\Requests\Examination;

use Illuminate\Foundation\Http\FormRequest;

class StoreExamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermissionTo('manage-exams');
    }

    public function rules(): array
    {
        return [
            'name'             => ['required', 'string', 'max:100'],
            'type'             => ['required', 'in:midterm,final,quiz,assignment,practical'],
            'class_id'         => ['required', 'integer', 'exists:classes,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'start_date'       => ['required', 'date'],
            'end_date'         => ['required', 'date', 'after_or_equal:start_date'],
            'description'      => ['nullable', 'string'],
        ];
    }
}
