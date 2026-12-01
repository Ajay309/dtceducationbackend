<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class EnrollmentService
{
    public function enroll(User $user, Course $course, ?int $orderItemId = null): Enrollment
    {
        try {
            return DB::transaction(function () use ($user, $course, $orderItemId) {
                $enrollment = Enrollment::create([
                    'user_id'       => $user->id,
                    'course_id'     => $course->id,
                    'order_item_id' => $orderItemId,
                    'status'        => 'active',
                    'enrolled_at'   => now(),
                ]);

                $course->increment('students_count');
                CartItem::where('user_id', $user->id)->where('course_id', $course->id)->delete();

                return $enrollment;
            });
        } catch (UniqueConstraintViolationException) {
            // double-click / race: pehle se enrolled h, wahi wapas do (wasRecentlyCreated = false)
            return Enrollment::where('user_id', $user->id)->where('course_id', $course->id)->firstOrFail();
        }
    }
}