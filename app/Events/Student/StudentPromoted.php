<?php

namespace App\Events\Student;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StudentPromoted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly array $studentIds,
        public readonly int   $newAcademicYearId,
    ) {}
}
