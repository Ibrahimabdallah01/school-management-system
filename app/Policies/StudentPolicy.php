<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isSuperAdmin() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['view-students', 'manage-students']);
    }

    public function view(User $user, Student $student): bool
    {
        if ($user->hasPermissionTo('view-students')) return true;
        if ($user->isStudent())  return $user->student?->id === $student->id;
        if ($user->isParent())   return $user->guardian?->student_id === $student->id;
        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('manage-students');
    }

    public function update(User $user, Student $student): bool
    {
        return $user->hasPermissionTo('manage-students');
    }

    public function delete(User $user, Student $student): bool
    {
        return $user->hasPermissionTo('manage-students');
    }

    public function promote(User $user): bool
    {
        return $user->hasAnyRole(['super-admin', 'school-admin']);
    }
}
