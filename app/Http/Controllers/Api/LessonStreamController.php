<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Lesson;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LessonStreamController extends Controller
{
    public function show(Request $request, int $lesson): JsonResponse
    {
        $lesson = Lesson::findOrFail($lesson);
        $user = $request->user();

        if ($user->status === 'blocked') {
            return $this->deny('Your account has been blocked.');
        }

        $courseId = DB::table('sections')->where('id', $lesson->section_id)->value('course_id');

        $enrolled = Enrollment::where('user_id', $user->id)
            ->where('course_id', $courseId)
            ->where('status', 'active')
            ->exists();

        if (! $enrolled && ! $lesson->is_free_preview) {
            return $this->deny('Enroll in this course to watch this lesson.');
        }

        if ($lesson->video_status !== 'ready' || ! $lesson->video_id) {
            return response()->json(['message' => 'This video is not ready yet.'], 409);
        }

        $embed = $this->embedUrl((string) $lesson->video_id);
        if (! $embed) {
            report(new \RuntimeException("Invalid video_id on lesson {$lesson->id}"));

            return response()->json(['message' => 'This video is not set up correctly.'], 502);
        }

        $position = (int) DB::table('lesson_progress')
            ->where('user_id', $user->id)
            ->where('lesson_id', $lesson->id)
            ->value('watched_seconds');

        return response()
            ->json(['data' => [
                'provider'      => 'vimeo',
                'embed_url'     => $embed,
                'last_position' => $position,
            ]])
            ->header('Cache-Control', 'no-store, private');
    }

    // Sirf Vimeo ka id (aur unlisted ke liye hash) allow, taaki URL mein kuch aur na ghus sake.
    // Baad mein Bunny / Stream lagana ho to sirf ye method badlega.
    private function embedUrl(string $videoId): ?string
    {
        if (! preg_match('/^(\d{5,15})(?::([a-z0-9]{6,20}))?$/i', $videoId, $m)) {
            return null;
        }

        $query = array_filter([
            'h'          => $m[2] ?? null,
            'dnt'        => 1,
            'title'      => 0,
            'byline'     => 0,
            'portrait'   => 0,
            'playsinline' => 1,
        ], fn ($v) => $v !== null);

        return 'https://player.vimeo.com/video/' . $m[1] . '?' . http_build_query($query);
    }

    private function deny(string $message): JsonResponse
    {
        return response()->json(['message' => $message], 403);
    }
}