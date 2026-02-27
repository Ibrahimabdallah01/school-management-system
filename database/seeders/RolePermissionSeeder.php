<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // Students
            'view-students',
            'manage-students',

            // Teachers
            'view-teachers',
            'manage-teachers',

            // Academic
            'manage-academic-years',
            'manage-classes',
            'manage-sections',
            'manage-subjects',

            // Attendance
            'view-attendance',
            'record-attendance',

            // Examination
            'view-marks',
            'enter-marks',
            'manage-exams',
            'publish-results',

            // Finance
            'view-finance',
            'manage-fees',
            'record-payments',
            'manage-expenses',

            // Reports
            'generate-reports',

            // System
            'manage-users',
            'manage-schools',
            'view-logs',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name'       => $permission,
                'guard_name' => 'web',
            ]);
        }

        $roles = [
            'super-admin' => $permissions,

            'school-admin' => [
                'view-students', 'manage-students',
                'view-teachers', 'manage-teachers',
                'manage-academic-years', 'manage-classes', 'manage-sections', 'manage-subjects',
                'view-attendance', 'record-attendance',
                'view-marks', 'enter-marks', 'manage-exams', 'publish-results',
                'view-finance', 'manage-fees', 'record-payments', 'manage-expenses',
                'generate-reports', 'manage-users', 'view-logs',
            ],

            'teacher' => [
                'view-students',
                'view-attendance', 'record-attendance',
                'view-marks', 'enter-marks',
                'generate-reports',
            ],

            'student' => [
                'view-marks',
                'view-attendance',
            ],

            'parent' => [
                'view-marks',
                'view-attendance',
            ],

            'accountant' => [
                'view-students',
                'view-finance', 'manage-fees', 'record-payments', 'manage-expenses',
                'generate-reports',
            ],
        ];

        foreach ($roles as $roleName => $rolePermissions) {
            $role = Role::firstOrCreate([
                'name'       => $roleName,
                'guard_name' => 'web',
            ]);
            $role->syncPermissions($rolePermissions);
        }

        $this->command->info('Roles and permissions seeded successfully.');
    }
}
