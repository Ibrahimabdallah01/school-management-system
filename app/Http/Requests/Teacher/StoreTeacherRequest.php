<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class StoreTeacherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermissionTo('manage-teachers');
    }

    public function rules(): array
    {
        return [
            'first_name'       => ['required', 'string', 'max:100'],
            'last_name'        => ['required', 'string', 'max:100'],
            'gender'           => ['required', 'in:male,female,other'],
            'date_of_birth'    => ['nullable', 'date', 'before:today'],
            'phone'            => ['nullable', 'string', 'max:20'],
            'phone_alt'        => ['nullable', 'string', 'max:20'],
            'qualification'    => ['nullable', 'string', 'max:255'],
            'specialization'   => ['nullable', 'string', 'max:255'],
            'experience_years' => ['nullable', 'string', 'max:10'],
            'joining_date'     => ['required', 'date'],
            'employment_type'  => ['nullable', 'in:full_time,part_time,contract'],
            'salary_amount'    => ['nullable', 'numeric', 'min:0'],
            'salary_type'      => ['nullable', 'in:monthly,hourly'],
            'photo'            => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'email'            => ['required', 'email', 'max:191'],
            'password'         => ['nullable', 'string', 'min:8'],
        ];
    }
}
