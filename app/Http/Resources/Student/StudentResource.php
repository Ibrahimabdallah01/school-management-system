<?php

namespace App\Http\Resources\Student;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'student_id'       => $this->student_id,
            'admission_number' => $this->admission_number,
            'full_name'        => $this->full_name,
            'first_name'       => $this->first_name,
            'last_name'        => $this->last_name,
            'middle_name'      => $this->middle_name,
            'email'            => $this->whenLoaded('user', fn() => $this->user?->email),
            'date_of_birth'    => $this->date_of_birth?->toDateString(),
            'age'              => $this->date_of_birth?->age,
            'gender'           => $this->gender,
            'blood_group'      => $this->blood_group,
            'nationality'      => $this->nationality,
            'religion'         => $this->religion,
            'address'          => $this->address,
            'photo_url'        => $this->photo
                                    ? asset('storage/' . $this->photo)
                                    : null,
            'admission_date'   => $this->admission_date?->toDateString(),
            'is_active'        => $this->is_active,
            'is_promoted'      => $this->is_promoted,

            'class' => $this->whenLoaded('classroom', fn() => [
                'id'   => $this->classroom->id,
                'name' => $this->classroom->name,
            ]),

            'section' => $this->whenLoaded('section', fn() => [
                'id'   => $this->section->id,
                'name' => $this->section->name,
            ]),

            'academic_year' => $this->whenLoaded('academicYear', fn() => [
                'id'   => $this->academicYear->id,
                'name' => $this->academicYear->name,
            ]),

            'guardian' => $this->whenLoaded('guardian', fn() => $this->guardian ? [
                'id'           => $this->guardian->id,
                'name'         => $this->guardian->full_name,
                'relationship' => $this->guardian->relationship,
                'phone'        => $this->guardian->phone,
                'email'        => $this->guardian->email,
            ] : null),

            'created_at' => $this->created_at->toDateTimeString(),
            'updated_at' => $this->updated_at->toDateTimeString(),
        ];
    }
}
