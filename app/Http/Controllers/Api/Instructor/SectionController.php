<?php

namespace App\Http\Controllers\Api\Instructor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Instructor\SectionRequest;
use App\Http\Resources\SectionResource;
use App\Models\Course;
use App\Models\Section;
use App\Services\CourseStatsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SectionController extends Controller
{
    public function __construct(private CourseStatsService $stats) {}

    public function index(Course $course)
    {
        $this->authorize('view', $course);

        return SectionResource::collection($course->sections()->with('lessons.resources')->get());
    }

    public function store(SectionRequest $request, Course $course)
    {
        $this->authorize('update', $course);

        $data = $request->validated();
        $data['position'] ??= (Section::where('course_id', $course->id)->max('position') ?? 0) + 1;

        $section = $course->sections()->create($data);

        return (new SectionResource($section))->response()->setStatusCode(201);
    }

    public function show(Section $section)
    {
        $this->authorize('view', $section->course);

        return new SectionResource($section->load('lessons.resources'));
    }

    public function update(SectionRequest $request, Section $section)
    {
        $this->authorize('update', $section->course);
        $section->update($request->validated());

        return new SectionResource($section);
    }

    public function destroy(Section $section)
    {
        $course = $section->course;
        $this->authorize('update', $course);

        $section->delete();   // lessons cascade
        $this->stats->recalculate($course);

        return response()->noContent();
    }

    public function reorder(Request $request, Course $course)
    {
        $this->authorize('update', $course);

        $ids = $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'distinct'],
        ])['ids'];

        if (Section::where('course_id', $course->id)->whereIn('id', $ids)->count() !== count($ids)) {
            return response()->json(['message' => 'Invalid section ids.'], 422);
        }

        DB::transaction(function () use ($ids) {
            foreach ($ids as $i => $id) {
                Section::where('id', $id)->update(['position' => $i + 1]);
            }
        });

        return response()->json(['message' => 'Sections reordered.']);
    }
}