<?php

namespace App\Http\Resources\Teacher;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TeacherResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'employee_id'      => $this->employee_id,
            'full_name'        => $this->full_name,
            'first_name'       => $this->first_name,
            'last_name'        => $this->last_name,
            'email'            => $this->whenLoaded('user', fn() => $this->user?->email),
            'gender'           => $this->gender,
            'date_of_birth'    => $this->date_of_birth?->toDateString(),
            'phone'            => $this->phone,
            'phone_alt'        => $this->phone_alt,
            'photo_url'        => $this->photo
                                    ? asset('storage/' . $this->photo)
                                    : null,
            'qualification'    => $this->qualification,
            'specialization'   => $this->specialization,
            'experience_years' => $this->experience_years,
            'joining_date'     => $this->joining_date?->toDateString(),
            'leaving_date'     => $this->leaving_date?->toDateString(),
            'employment_type'  => $this->employment_type,
            'salary_amount'    => $this->salary_amount,
            'salary_type'      => $this->salary_type,
            'is_active'        => $this->is_active,

            'classes' => $this->whenLoaded('classes', fn() =>
                $this->classes->map(fn($c) => [
                    'id'              => $c->id,
                    'name'            => $c->name,
                    'is_class_teacher'=> $c->pivot->is_class_teacher,
                ])
            ),

            'subjects' => $this->whenLoaded('subjects', fn() =>
                $this->subjects->map(fn($s) => [
                    'id'   => $s->id,
                    'name' => $s->name,
                    'code' => $s->code,
                ])
            ),

            'created_at' => $this->created_at->toDateTimeString(),
            'updated_at' => $this->updated_at->toDateTimeString(),
        ];
    }
}
