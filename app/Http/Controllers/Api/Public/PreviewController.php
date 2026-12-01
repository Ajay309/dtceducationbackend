<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;

class PreviewController extends Controller
{
    // GET /api/courses/{slug}/lessons/{lesson}/preview   (public, bina login ke)
    public function show(string $slug, int $lesson)
    {
        $course = Course::published()->where('slug', $slug)->firstOrFail();

        // Sirf isi course ka, aur sirf "free preview" wala lesson. Baaki sab 404.
        $lesson = Lesson::where('id', $lesson)
            ->where('is_free_preview', true)
            ->whereHas('section', fn ($q) => $q->where('course_id', $course->id))
            ->firstOrFail();

        return response()->json([
            'data' => [
                'id'               => $lesson->id,
                'title'            => $lesson->title,
                'duration_seconds' => $lesson->duration_seconds,
                // TODO (Bunny jodne ke baad): VideoService se signed embed URL, jab video_status === 'ready'
                'embed_url'        => null,
            ],
        ]);
    }
}