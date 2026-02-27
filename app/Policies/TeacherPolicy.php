<?php

namespace App\Policies;

use App\Models\Teacher;
use App\Models\User;

class TeacherPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isSuperAdmin() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['view-teachers', 'manage-teachers']);
    }

    public function view(User $user, Teacher $teacher): bool
    {
        if ($user->hasPermissionTo('view-teachers')) return true;
        if ($user->isTeacher()) return $user->teacher?->id === $teacher->id;
        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('manage-teachers');
    }

    public function update(User $user, Teacher $teacher): bool
    {
        return $user->hasPermissionTo('manage-teachers');
    }

    public function delete(User $user, Teacher $teacher): bool
    {
        return $user->hasPermissionTo('manage-teachers');
    }
}
