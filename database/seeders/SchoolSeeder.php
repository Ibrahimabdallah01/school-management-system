<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\ClassRoom;
use App\Models\GradeConfiguration;
use App\Models\School;
use App\Models\Section;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class SchoolSeeder extends Seeder
{
    public function run(): void
    {
        // ── 1. Create School ──────────────────────────────────────
        $school = School::create([
            'name'                 => 'Greenfield Academy',
            'slug'                 => 'greenfield-academy',
            'email'                => 'info@greenfield.edu',
            'phone'                => '+1-555-0100',
            'address'              => '123 Education Street, Learning City',
            'subscription_plan'    => 'pro',
            'subscription_ends_at' => now()->addYear(),
            'is_active'            => true,
            'timezone'             => 'UTC',
            'currency'             => 'USD',
        ]);

        // ── 2. Set team (school) context for Spatie ───────────────
        app()->instance('current_school_id', $school->id);
        app(PermissionRegistrar::class)->setPermissionsTeamId($school->id);

        // ── 3. Create Super Admin ─────────────────────────────────
        $superAdmin = User::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'name'      => 'Super Admin',
            'email'     => 'superadmin@sms.com',
            'password'  => Hash::make('password'),
        ]);
        $superAdmin->assignRole('super-admin');

        // ── 4. Create School Admin ────────────────────────────────
        $admin = User::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'name'      => 'School Admin',
            'email'     => 'admin@greenfield.edu',
            'password'  => Hash::make('password'),
        ]);
        $admin->assignRole('school-admin');

        // ── 5. Academic Year ──────────────────────────────────────
        $year = AcademicYear::create([
            'school_id'   => $school->id,
            'name'        => '2024-2025',
            'start_date'  => '2024-09-01',
            'end_date'    => '2025-06-30',
            'is_current'  => true,
            'description' => 'Current academic year',
        ]);

        // ── 6. Classes + Sections ─────────────────────────────────
        $classesData = [
            ['name' => 'Grade 9',  'numeric_name' => 9],
            ['name' => 'Grade 10', 'numeric_name' => 10],
            ['name' => 'Grade 11', 'numeric_name' => 11],
            ['name' => 'Grade 12', 'numeric_name' => 12],
        ];

        foreach ($classesData as $classData) {
            $class = ClassRoom::create([
                'school_id'        => $school->id,
                'academic_year_id' => $year->id,
                'name'             => $classData['name'],
                'numeric_name'     => $classData['numeric_name'],
                'capacity'         => 40,
            ]);

            foreach (['A', 'B'] as $sectionName) {
                Section::create([
                    'school_id' => $school->id,
                    'class_id'  => $class->id,
                    'name'      => $sectionName,
                    'capacity'  => 35,
                ]);
            }
        }

        // ── 7. Subjects ───────────────────────────────────────────
        $subjects = [
            ['name' => 'Mathematics',        'code' => 'MATH', 'credit_hours' => 4.0],
            ['name' => 'English Language',   'code' => 'ENG',  'credit_hours' => 4.0],
            ['name' => 'Science',            'code' => 'SCI',  'credit_hours' => 3.0],
            ['name' => 'History',            'code' => 'HIST', 'credit_hours' => 2.0],
            ['name' => 'Computer Science',   'code' => 'CS',   'credit_hours' => 3.0],
            ['name' => 'Physical Education', 'code' => 'PE',   'credit_hours' => 1.0],
        ];

        foreach ($subjects as $subjectData) {
            Subject::create([
                'school_id'  => $school->id,
                'full_marks' => 100,
                'pass_marks' => 40,
                'type'       => 'theory',
                ...$subjectData,
            ]);
        }

        // ── 8. Grade Configuration ────────────────────────────────
        $grades = [
            ['min_marks' => 90, 'max_marks' => 100, 'grade' => 'A+', 'grade_point' => 4.0, 'remarks' => 'Outstanding'],
            ['min_marks' => 80, 'max_marks' => 89,  'grade' => 'A',  'grade_point' => 4.0, 'remarks' => 'Excellent'],
            ['min_marks' => 70, 'max_marks' => 79,  'grade' => 'B+', 'grade_point' => 3.3, 'remarks' => 'Very Good'],
            ['min_marks' => 60, 'max_marks' => 69,  'grade' => 'B',  'grade_point' => 3.0, 'remarks' => 'Good'],
            ['min_marks' => 50, 'max_marks' => 59,  'grade' => 'C+', 'grade_point' => 2.3, 'remarks' => 'Above Average'],
            ['min_marks' => 40, 'max_marks' => 49,  'grade' => 'C',  'grade_point' => 2.0, 'remarks' => 'Average'],
            ['min_marks' => 0,  'max_marks' => 39,  'grade' => 'F',  'grade_point' => 0.0, 'remarks' => 'Fail'],
        ];

        foreach ($grades as $grade) {
            GradeConfiguration::create([
                'school_id' => $school->id,
                ...$grade,
            ]);
        }

        $this->command->info('');
        $this->command->info('✅ School seeded successfully!');
        $this->command->info('');
        $this->command->info('Login credentials:');
        $this->command->info('  Super Admin  → superadmin@sms.com   / password');
        $this->command->info('  School Admin → admin@greenfield.edu / password');
        $this->command->info('');
    }
}
