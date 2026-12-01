<?php

namespace App\Http\Controllers\Api\Instructor;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourseResource;
use App\Models\Course;
use App\Services\CourseApprovalService;

class CourseSubmissionController extends Controller
{
    public function __invoke(Course $course, CourseApprovalService $approval)
    {
        $this->authorize('update', $course);

        return new CourseResource($approval->submit($course)->load('category'));
    }
}