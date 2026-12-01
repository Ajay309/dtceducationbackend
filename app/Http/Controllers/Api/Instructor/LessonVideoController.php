<?php

namespace App\Http\Controllers\Api\Instructor;

use App\Exceptions\VideoHostException;
use App\Http\Controllers\Controller;
use App\Http\Resources\LessonItemResource;
use App\Models\Lesson;
use App\Services\CourseStatsService;
use App\Services\VimeoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LessonVideoController extends Controller
{
    public function __construct(
        private VimeoService $vimeo,
        private CourseStatsService $stats,
    ) {}

    /** Vimeo par naya video banao aur browser ko seedha upload ka link do */
    public function store(Request $request, Lesson $lesson): JsonResponse
    {
        $course = $lesson->section->course;
        $this->authorize('update', $course);

        // Vimeo ko upload shuru karne se pehle file ka size chahiye
        $data = $request->validate([
            'size' => ['required', 'integer', 'min:1', 'max:2147483648'],   // 2 GB, builder ki limit ke barabar
        ]);

        $oldVideoId = $lesson->video_id;

        try {
            $upload = $this->vimeo->createUpload((int) $data['size'], $lesson->title);
        } catch (VideoHostException $e) {
            return response()->json(['message' => $e->getMessage()], $e->status);
        }

        $lesson->update(['video_id' => $upload['video_id'], 'video_status' => 'uploading', 'duration_seconds' => 0]);
        $this->stats->recalculate($course);

        // Replace karne par purana video Vimeo se hatao (fail ho to sirf log hota h)
        if ($oldVideoId) {
            $this->vimeo->deleteVideo($oldVideoId);
        }

        return response()->json($upload, 201);
    }

    /** Vimeo se taaza status aur duration lekar lesson update karo */
    public function sync(Lesson $lesson)
    {
        $course = $lesson->section->course;
        $this->authorize('update', $course);

        if (blank($lesson->video_id)) {
            return new LessonItemResource($lesson->load('resources'));
        }

        try {
            $video = $this->vimeo->getVideo($lesson->video_id);
        } catch (VideoHostException $e) {
            return response()->json(['message' => $e->getMessage()], $e->status);
        }

        if ($video === null) {
            // Vimeo par video nahi mila (Vimeo se delete hua ho)
            $lesson->update(['video_id' => null, 'video_status' => 'none', 'duration_seconds' => 0]);
        } else {
            $status = $this->vimeo->mapStatus($video);

            $lesson->update([
                'video_status'     => $status,
                'duration_seconds' => $status === 'ready' ? (int) round($video['duration'] ?? 0) : $lesson->duration_seconds,
            ]);
        }

        $this->stats->recalculate($course);

        return new LessonItemResource($lesson->fresh()->load('resources'));
    }

    /** Video hatao: Vimeo se bhi, aur lesson se bhi */
    public function destroy(Lesson $lesson)
    {
        $course = $lesson->section->course;
        $this->authorize('update', $course);

        if ($lesson->video_id) {
            $this->vimeo->deleteVideo($lesson->video_id);
        }

        $lesson->update(['video_id' => null, 'video_status' => 'none', 'duration_seconds' => 0]);
        $this->stats->recalculate($course);

        return new LessonItemResource($lesson->load('resources'));
    }
}