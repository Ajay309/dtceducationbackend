<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CertificateService
{
    // Pehle se bana ho to wahi wapas, warna completion check karke naya banao
    public function issue(User $user, Course $course): Certificate
    {
        $existing = Certificate::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $enrolled = DB::table('enrollments')
            ->where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->exists();

        abort_unless($enrolled, 403, 'You are not enrolled in this course.');
        abort_unless($this->isCompleted($user, $course), 422, 'Complete all lessons to get your certificate.');

        return Certificate::create([
            'code'      => $this->uniqueCode(),
            'user_id'   => $user->id,
            'course_id' => $course->id,
            'issued_at' => now(),
        ]);
    }

    public function isCompleted(User $user, Course $course): bool
    {
        $lessonIds = DB::table('lessons')
            ->join('sections', 'sections.id', '=', 'lessons.section_id')
            ->where('sections.course_id', $course->id)
            ->pluck('lessons.id');

        if ($lessonIds->isEmpty()) {
            return false;
        }

        // Column ka naam alag ho to yahan badlo (jaise completed_at ho to ->whereNotNull('completed_at'))
        $done = DB::table('lesson_progress')
            ->where('user_id', $user->id)
            ->whereIn('lesson_id', $lessonIds)
            ->where('is_completed', true)
            ->distinct()
            ->count('lesson_id');

        return $done >= $lessonIds->count();
    }

    private function uniqueCode(): string
    {
        do {
            $code = 'DTC-' . Str::upper(Str::random(10));
        } while (Certificate::where('code', $code)->exists());

        return $code;
    }
}