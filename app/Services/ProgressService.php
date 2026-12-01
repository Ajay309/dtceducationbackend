<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Section;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class ProgressService
{
    private const COMPLETE_AT = 0.9;   // 90% dekhne pe lesson complete

    public function record(User $user, Lesson $lesson, Enrollment $enrollment, int $watched, ?bool $completed): LessonProgress
    {
        try {
            return $this->save($user, $lesson, $enrollment, $watched, $completed);
        } catch (UniqueConstraintViolationException) {
            // do tabs ek saath: dusri baar row mil jayegi
            return $this->save($user, $lesson, $enrollment, $watched, $completed);
        }
    }

    public function courseProgress(int $userId, int $courseId): array
    {
        $lessonIds = Lesson::whereIn('section_id', Section::where('course_id', $courseId)->select('id'))->select('id');

        $total = (clone $lessonIds)->count();
        $done  = LessonProgress::where('user_id', $userId)
            ->where('is_completed', true)
            ->whereIn('lesson_id', (clone $lessonIds))
            ->count();

        return [
            'completed_lessons' => $done,
            'total_lessons'     => $total,
            'percent'           => $total > 0 ? (int) round($done / $total * 100) : 0,
            'course_completed'  => $total > 0 && $done >= $total,
        ];
    }

    private function save(User $user, Lesson $lesson, Enrollment $enrollment, int $watched, ?bool $completed): LessonProgress
    {
        return DB::transaction(function () use ($user, $lesson, $enrollment, $watched, $completed) {
            $progress = LessonProgress::firstOrNew(['user_id' => $user->id, 'lesson_id' => $lesson->id]);
            $wasCompleted = (bool) $progress->is_completed;

            // duration pata ho to us se zyada position save nahi hoti
            $duration = (int) $lesson->duration_seconds;
            if ($duration > 0) {
                $watched = min($watched, $duration);
            }

            $isCompleted = match (true) {
                $completed === true  => true,
                $completed === false => false,
                default              => $wasCompleted || ($duration > 0 && $watched >= $duration * self::COMPLETE_AT),
            };

            $progress->watched_seconds = $watched;          // resume position
            $progress->is_completed    = $isCompleted;
            $progress->completed_at    = $isCompleted ? ($progress->completed_at ?? now()) : null;
            $progress->save();

            // "continue learning" ke liye last lesson (sirf badle tab write)
            Enrollment::whereKey($enrollment->id)
                ->where(fn ($q) => $q->whereNull('last_lesson_id')->orWhere('last_lesson_id', '!=', $lesson->id))
                ->update(['last_lesson_id' => $lesson->id]);

            if ($isCompleted !== $wasCompleted) {
                $this->syncCourseCompletion($enrollment->id, $user->id, $lesson->section->course_id);
            }

            return $progress;
        });
    }

    private function syncCourseCompletion(int $enrollmentId, int $userId, int $courseId): void
    {
        if ($this->courseProgress($userId, $courseId)['course_completed']) {
            Enrollment::whereKey($enrollmentId)->whereNull('completed_at')->update(['completed_at' => now()]);
        } else {
            Enrollment::whereKey($enrollmentId)->whereNotNull('completed_at')->update(['completed_at' => null]);
        }
    }
}