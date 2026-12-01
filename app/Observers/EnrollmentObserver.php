<?php

namespace App\Observers;

use App\Mail\EnrolledMail;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class EnrollmentObserver
{
    public bool $afterCommit = true;

    public function created(Enrollment $enrollment): void
    {
        $user = User::find($enrollment->user_id);
        $course = Course::find($enrollment->course_id);

        if (! $user || ! $course) {
            return;
        }

        try {
            Mail::to($user->email)->send(new EnrolledMail($user, $course));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}