<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectCourseRequest;
use App\Http\Resources\CourseResource;
use App\Models\Course;
use App\Services\CourseApprovalService;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $courses = Course::with(['category', 'instructor'])
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->q, fn ($q, $term) => $q->where('title', 'like', "%{$term}%"))
            ->latest()
            ->paginate(15);

        return CourseResource::collection($courses);
    }

    public function show(Course $course)
    {
        return new CourseResource($course->load(['category', 'instructor', 'sections.lessons.resources']));
    }

    public function approve(Course $course, CourseApprovalService $approval)
    {
        return new CourseResource($approval->approve($course)->load(['category', 'instructor']));
    }

    public function reject(RejectCourseRequest $request, Course $course, CourseApprovalService $approval)
    {
        return new CourseResource($approval->reject($course, $request->validated('reason'))->load(['category', 'instructor']));
    }
}