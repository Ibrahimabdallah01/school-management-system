<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;

class StoreStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermissionTo('manage-students');
    }

    public function rules(): array
    {
        return [
            'first_name'       => ['required', 'string', 'max:100'],
            'last_name'        => ['required', 'string', 'max:100'],
            'middle_name'      => ['nullable', 'string', 'max:100'],
            'date_of_birth'    => ['required', 'date', 'before:today'],
            'gender'           => ['required', 'in:male,female,other'],
            'blood_group'      => ['nullable', 'in:A+,A-,B+,B-,O+,O-,AB+,AB-'],
            'nationality'      => ['nullable', 'string', 'max:100'],
            'religion'         => ['nullable', 'string', 'max:50'],
            'address'          => ['nullable', 'string', 'max:500'],
            'previous_school'  => ['nullable', 'string', 'max:255'],
            'medical_notes'    => ['nullable', 'string', 'max:1000'],
            'class_id'         => ['required', 'integer', 'exists:classes,id'],
            'section_id'       => ['required', 'integer', 'exists:sections,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'admission_date'   => ['nullable', 'date'],
            'photo'            => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],

            'guardian'                => ['nullable', 'array'],
            'guardian.first_name'     => ['required_with:guardian', 'string', 'max:100'],
            'guardian.last_name'      => ['required_with:guardian', 'string', 'max:100'],
            'guardian.relationship'   => ['required_with:guardian', 'in:father,mother,guardian,other'],
            'guardian.phone'          => ['required_with:guardian', 'string', 'max:20'],
            'guardian.email'          => ['nullable', 'email', 'max:191'],
        ];
    }

    public function messages(): array
    {
        return [
            'class_id.exists'         => 'Selected class does not exist.',
            'section_id.exists'       => 'Selected section does not exist.',
            'academic_year_id.exists' => 'Selected academic year does not exist.',
            'date_of_birth.before'    => 'Date of birth must be in the past.',
        ];
    }
}
