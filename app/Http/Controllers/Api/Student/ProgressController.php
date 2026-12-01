<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\ProgressRequest;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Services\ProgressService;

class ProgressController extends Controller
{
    public function __invoke(ProgressRequest $request, Lesson $lesson, ProgressService $progress)
    {
        $user = $request->user();
        $courseId = $lesson->section->course_id;

        $enrollment = Enrollment::where('user_id', $user->id)
            ->where('course_id', $courseId)
            ->where('status', 'active')
            ->first();

        if (! $enrollment) {
            return response()->json(['message' => 'You are not enrolled in this course.'], 403);
        }

        $record = $progress->record(
            $user,
            $lesson,
            $enrollment,
            (int) $request->validated('watched_seconds'),
            $request->filled('completed') ? $request->boolean('completed') : null,
        );

        return response()->json(['data' => [
            'lesson_id'       => $lesson->id,
            'watched_seconds' => $record->watched_seconds,
            'is_completed'    => $record->is_completed,
            'completed_at'    => $record->completed_at,
            'course_progress' => $progress->courseProgress($user->id, $courseId),
        ]]);
    }
}