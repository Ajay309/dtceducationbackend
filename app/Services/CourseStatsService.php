<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Lesson;

class CourseStatsService
{
    // courses.total_lessons / total_duration_seconds update karta h
    public function recalculate(Course $course): void
    {
        $lessons = Lesson::whereIn('section_id', $course->sections()->select('id'));

        $course->update([
            'total_lessons'          => (clone $lessons)->count(),
            'total_duration_seconds' => (int) (clone $lessons)->where('video_status', 'ready')->sum('duration_seconds'),
        ]);
    }
}