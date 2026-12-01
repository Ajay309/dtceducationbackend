<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Http\Resources\EnrollmentResource;
use App\Models\Course;
use App\Models\Enrollment;
use App\Services\EnrollmentService;
use Illuminate\Http\Request;

class FreeEnrollmentController extends Controller
{
    public function __invoke(Request $request, Course $course, EnrollmentService $enrollments)
    {
        $user = $request->user();

        abort_unless($course->status === 'published', 404, 'Course not found.');

        if ((float) $course->selling_price > 0) {
            return response()->json(['message' => 'This is a paid course. Please use checkout.'], 422);
        }

        $existing = Enrollment::where('user_id', $user->id)->where('course_id', $course->id)->first();

        if ($existing) {
            return $existing->status === 'active'
                ? response()->json(['message' => 'You are already enrolled in this course.'], 409)
                : response()->json(['message' => 'Your access to this course was removed. Contact support.'], 403);
        }

        $enrollment = $enrollments->enroll($user, $course);

        if (! $enrollment->wasRecentlyCreated) {
            return response()->json(['message' => 'You are already enrolled in this course.'], 409);
        }

        $enrollment->load(['course.category:id,name,slug', 'course.instructor:id,name,avatar']);

        return (new EnrollmentResource($enrollment))->response()->setStatusCode(201);
    }
}