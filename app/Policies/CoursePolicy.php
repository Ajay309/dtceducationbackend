<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

class CoursePolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'instructor'], true);
    }

    public function create(User $user): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        // instructor tabhi course bana sakta h jab admin ne approve kiya ho
        return $user->role === 'instructor' && (bool) $user->instructorProfile?->is_approved;
    }

    public function view(User $user, Course $course): bool   { return $this->manages($user, $course); }
    public function update(User $user, Course $course): bool { return $this->manages($user, $course); }
    public function delete(User $user, Course $course): bool { return $this->manages($user, $course); }
    public function viewStudents(User $user, Course $course): bool { return $this->manages($user, $course); }

    private function manages(User $user, Course $course): bool
    {
        return $user->role === 'admin'
            || ($user->role === 'instructor' && $course->instructor_id === $user->id);
    }
}