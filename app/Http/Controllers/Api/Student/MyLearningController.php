<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Http\Resources\LearningCourseResource;
use App\Http\Resources\MyCourseResource;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\LessonProgress;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MyLearningController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'filter' => ['nullable', Rule::in(['in_progress', 'completed'])],
            'q'      => ['nullable', 'string', 'max:100'],
        ]);

        $user = $request->user();
        $filter = $request->input('filter');

        $enrollments = Enrollment::where('user_id', $user->id)
            ->where('status', 'active')
            ->with(['course.category:id,name,slug', 'course.instructor:id,name,avatar', 'lastLesson:id,title'])
            ->when($filter === 'completed', fn ($q) => $q->whereNotNull('completed_at'))
            ->when($filter === 'in_progress', fn ($q) => $q->whereNull('completed_at'))
            ->when($request->input('q'), function ($q, $term) {
                $like = '%' . addcslashes($term, '%_\\') . '%';
                $q->whereHas('course', fn ($c) => $c->where('title', 'like', $like));
            })
            ->orderByDesc('enrolled_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        // ek hi query me saare courses ke completed lessons ginte h
        $counts = LessonProgress::query()
            ->join('lessons', 'lessons.id', '=', 'lesson_progress.lesson_id')
            ->join('sections', 'sections.id', '=', 'lessons.section_id')
            ->where('lesson_progress.user_id', $user->id)
            ->where('lesson_progress.is_completed', true)
            ->whereIn('sections.course_id', $enrollments->pluck('course_id')->all())
            ->groupBy('sections.course_id')
            ->selectRaw('sections.course_id as course_id, COUNT(*) as total')
            ->pluck('total', 'course_id');

        $enrollments->getCollection()->each(
            fn ($e) => $e->setAttribute('completed_lessons', (int) ($counts[$e->course_id] ?? 0))
        );

        return MyCourseResource::collection($enrollments);
    }

    public function show(Request $request, int $courseId)
    {
        $user = $request->user();

        abort_unless(Course::whereKey($courseId)->exists(), 404, 'Course not found.');

        $enrollment = Enrollment::where('user_id', $user->id)->where('course_id', $courseId)->first();

        if (! $enrollment || $enrollment->status !== 'active') {
            return response()->json(['message' => 'You are not enrolled in this course.'], 403);
        }

        // archived/unpublished course bhi dikhega, kyunki students ka access rehta h
        $enrollment->load([
            'course.category:id,name,slug',
            'course.instructor:id,name,avatar',
            'course.sections.lessons.resources',
            'course.sections.lessons.progress' => fn ($q) => $q->where('user_id', $user->id),
        ]);

        return new LearningCourseResource($enrollment);
    }
}