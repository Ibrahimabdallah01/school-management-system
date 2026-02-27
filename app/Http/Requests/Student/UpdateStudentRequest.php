<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermissionTo('manage-students');
    }

    public function rules(): array
    {
        return [
            'first_name'      => ['sometimes', 'string', 'max:100'],
            'last_name'       => ['sometimes', 'string', 'max:100'],
            'middle_name'     => ['nullable', 'string', 'max:100'],
            'date_of_birth'   => ['sometimes', 'date', 'before:today'],
            'gender'          => ['sometimes', 'in:male,female,other'],
            'blood_group'     => ['nullable', 'in:A+,A-,B+,B-,O+,O-,AB+,AB-'],
            'class_id'        => ['sometimes', 'integer', 'exists:classes,id'],
            'section_id'      => ['sometimes', 'integer', 'exists:sections,id'],
            'address'         => ['nullable', 'string', 'max:500'],
            'medical_notes'   => ['nullable', 'string', 'max:1000'],
            'photo'           => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active'       => ['nullable', 'boolean'],
        ];
    }
}
