<?php

namespace App\Services;

use App\Models\Course;
use Illuminate\Validation\ValidationException;

class CourseApprovalService
{
    // course publish ke laayak h ya nahi, missing cheezon ki list
    public function readinessErrors(Course $course): array
    {
        $errors = [];

        if (blank($course->thumbnail)) {
            $errors[] = 'Course thumbnail is required.';
        }
        if (blank($course->description)) {
            $errors[] = 'Course description is required.';
        }
        if ($course->sections()->count() === 0) {
            $errors[] = 'Add at least one section.';
        }
        if ($course->lessons()->count() === 0) {
            $errors[] = 'Add at least one lesson.';
        }

        if (config('lms.require_ready_videos')) {
            $notReady = $course->lessons()->where('lessons.video_status', '!=', 'ready')->count();
            if ($notReady > 0) {
                $errors[] = "{$notReady} lesson(s) do not have a ready video yet.";
            }
        }

        return $errors;
    }

    public function submit(Course $course): Course
    {
        abort_if($course->status === 'pending_review', 409, 'Course is already submitted for review.');
        abort_unless(in_array($course->status, ['draft', 'rejected']), 409, 'Only draft or rejected courses can be submitted.');

        $this->ensureReady($course);

        $course->update(['status' => 'pending_review', 'rejection_reason' => null]);

        return $course;
    }

    public function approve(Course $course): Course
    {
        abort_unless(in_array($course->status, ['pending_review', 'draft']), 409, 'Only draft or pending courses can be approved.');

        $this->ensureReady($course);

        $course->update([
            'status'           => 'published',
            'published_at'     => $course->published_at ?? now(),
            'rejection_reason' => null,
        ]);

        return $course;
    }

    public function reject(Course $course, string $reason): Course
    {
        abort_unless($course->status === 'pending_review', 409, 'Only courses pending review can be rejected.');

        $course->update(['status' => 'rejected', 'rejection_reason' => $reason]);

        return $course;
    }

    private function ensureReady(Course $course): void
    {
        $errors = $this->readinessErrors($course);

        if ($errors) {
            throw ValidationException::withMessages(['course' => $errors]);
        }
    }
}