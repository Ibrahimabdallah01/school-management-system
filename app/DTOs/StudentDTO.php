<?php

namespace App\DTOs;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

readonly class StudentDTO
{
    public function __construct(
        public string        $firstName,
        public string        $lastName,
        public ?string       $middleName,
        public string        $dateOfBirth,
        public string        $gender,
        public int           $classId,
        public int           $sectionId,
        public int           $academicYearId,
        public string        $admissionDate,
        public ?string       $bloodGroup,
        public ?string       $nationality,
        public ?string       $religion,
        public ?string       $address,
        public ?string       $previousSchool,
        public ?string       $medicalNotes,
        public ?UploadedFile $photo,
        public ?string       $guardianFirstName,
        public ?string       $guardianLastName,
        public ?string       $guardianRelationship,
        public ?string       $guardianPhone,
        public ?string       $guardianEmail,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            firstName:            $request->input('first_name'),
            lastName:             $request->input('last_name'),
            middleName:           $request->input('middle_name'),
            dateOfBirth:          $request->input('date_of_birth'),
            gender:               $request->input('gender'),
            classId:              (int) $request->input('class_id'),
            sectionId:            (int) $request->input('section_id'),
            academicYearId:       (int) $request->input('academic_year_id'),
            admissionDate:        $request->input('admission_date', today()->toDateString()),
            bloodGroup:           $request->input('blood_group'),
            nationality:          $request->input('nationality'),
            religion:             $request->input('religion'),
            address:              $request->input('address'),
            previousSchool:       $request->input('previous_school'),
            medicalNotes:         $request->input('medical_notes'),
            photo:                $request->file('photo'),
            guardianFirstName:    $request->input('guardian.first_name'),
            guardianLastName:     $request->input('guardian.last_name'),
            guardianRelationship: $request->input('guardian.relationship'),
            guardianPhone:        $request->input('guardian.phone'),
            guardianEmail:        $request->input('guardian.email'),
        );
    }

    public function toArray(): array
    {
        return [
            'first_name'       => $this->firstName,
            'last_name'        => $this->lastName,
            'middle_name'      => $this->middleName,
            'date_of_birth'    => $this->dateOfBirth,
            'gender'           => $this->gender,
            'class_id'         => $this->classId,
            'section_id'       => $this->sectionId,
            'academic_year_id' => $this->academicYearId,
            'admission_date'   => $this->admissionDate,
            'blood_group'      => $this->bloodGroup,
            'nationality'      => $this->nationality,
            'religion'         => $this->religion,
            'address'          => $this->address,
            'previous_school'  => $this->previousSchool,
            'medical_notes'    => $this->medicalNotes,
        ];
    }
}
