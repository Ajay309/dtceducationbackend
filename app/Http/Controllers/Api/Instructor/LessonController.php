<?php

namespace App\Http\Controllers\Api\Instructor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Instructor\LessonRequest;
use App\Http\Resources\LessonItemResource;
use App\Models\Lesson;
use App\Models\Section;
use App\Services\CourseStatsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LessonController extends Controller
{
    public function __construct(private CourseStatsService $stats) {}

    public function index(Section $section)
    {
        $this->authorize('view', $section->course);

        return LessonItemResource::collection($section->lessons()->with('resources')->get());
    }

    public function store(LessonRequest $request, Section $section)
    {
        $course = $section->course;
        $this->authorize('update', $course);

        $data = $request->validated();
        $data['position'] ??= (Lesson::where('section_id', $section->id)->max('position') ?? 0) + 1;

        $lesson = $section->lessons()->create($data);
        $this->stats->recalculate($course);

        return (new LessonItemResource($lesson))->response()->setStatusCode(201);
    }

    public function show(Lesson $lesson)
    {
        $this->authorize('view', $lesson->section->course);

        return new LessonItemResource($lesson->load('resources'));
    }

    public function update(LessonRequest $request, Lesson $lesson)
    {
        $this->authorize('update', $lesson->section->course);
        $lesson->update($request->validated());

        return new LessonItemResource($lesson);
    }

    public function destroy(Lesson $lesson)
    {
        $course = $lesson->section->course;
        $this->authorize('update', $course);

        $lesson->delete();
        $this->stats->recalculate($course);

        return response()->noContent();
    }

    public function reorder(Request $request, Section $section)
    {
        $this->authorize('update', $section->course);

        $ids = $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'distinct'],
        ])['ids'];

        if (Lesson::where('section_id', $section->id)->whereIn('id', $ids)->count() !== count($ids)) {
            return response()->json(['message' => 'Invalid lesson ids.'], 422);
        }

        DB::transaction(function () use ($ids) {
            foreach ($ids as $i => $id) {
                Lesson::where('id', $id)->update(['position' => $i + 1]);
            }
        });

        return response()->json(['message' => 'Lessons reordered.']);
    }
}