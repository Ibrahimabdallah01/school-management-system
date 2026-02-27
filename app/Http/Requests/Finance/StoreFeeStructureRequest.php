<?php

namespace App\Http\Requests\Finance;

use Illuminate\Foundation\Http\FormRequest;

class StoreFeeStructureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermissionTo('manage-fees');
    }

    public function rules(): array
    {
        return [
            'name'             => ['required', 'string', 'max:100'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'class_id'         => ['nullable', 'integer', 'exists:classes,id'],
            'fee_type'         => ['required', 'in:tuition,transport,exam,library,laboratory,sports,uniform,other'],
            'amount'           => ['required', 'numeric', 'min:0'],
            'due_date'         => ['required', 'date'],
            'is_recurring'     => ['nullable', 'boolean'],
            'recurrence'       => ['nullable', 'in:monthly,quarterly,annually'],
            'description'      => ['nullable', 'string'],
        ];
    }
}
