<?php

namespace App\Http\Controllers\Api\Instructor;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourseStudentResource;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\LessonProgress;
use Illuminate\Http\Request;

class CourseStudentController extends Controller
{
    // GET /api/instructor/courses/{course}/students
    public function index(Request $request, Course $course)
    {
        // instructor sirf apne course ke students dekhega, admin sabke
        $this->authorize('viewStudents', $course);

        $request->validate([
            'q'         => ['nullable', 'string', 'max:100'],
            'status'    => ['nullable', 'in:active,refunded,revoked'],
            'completed' => ['nullable', 'in:yes,no'],
            'sort'      => ['nullable', 'in:newest,oldest,name'],
            'per_page'  => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Enrollment::query()
            ->select('enrollments.*')
            ->join('users', 'users.id', '=', 'enrollments.user_id')
            ->where('enrollments.course_id', $course->id)
            ->with(['user:id,name,email,avatar', 'lastLesson:id,title'])
            ->when($request->status, fn ($q, $status) => $q->where('enrollments.status', $status))
            ->when($request->completed === 'yes', fn ($q) => $q->whereNotNull('enrollments.completed_at'))
            ->when($request->completed === 'no', fn ($q) => $q->whereNull('enrollments.completed_at'))
            ->when($request->q, function ($q, $term) {
                $q->where(function ($w) use ($term) {
                    $w->where('users.name', 'like', "%{$term}%")
                      ->orWhere('users.email', 'like', "%{$term}%");
                });
            });

        match ($request->input('sort', 'newest')) {
            'name'   => $query->orderBy('users.name')->orderBy('enrollments.id'),
            'oldest' => $query->orderBy('enrollments.enrolled_at')->orderBy('enrollments.id'),
            default  => $query->orderByDesc('enrollments.enrolled_at')->orderByDesc('enrollments.id'),
        };

        $enrollments = $query->paginate($request->integer('per_page', 15))->withQueryString();

        // ek hi query me is page ke saare students ke completed lessons ginte h
        $counts = LessonProgress::query()
            ->join('lessons', 'lessons.id', '=', 'lesson_progress.lesson_id')
            ->join('sections', 'sections.id', '=', 'lessons.section_id')
            ->where('sections.course_id', $course->id)
            ->where('lesson_progress.is_completed', true)
            ->whereIn('lesson_progress.user_id', $enrollments->pluck('user_id')->all())
            ->groupBy('lesson_progress.user_id')
            ->selectRaw('lesson_progress.user_id as user_id, COUNT(*) as total')
            ->pluck('total', 'user_id');

        $enrollments->getCollection()->each(function ($e) use ($counts, $course) {
            $e->setAttribute('completed_lessons', (int) ($counts[$e->user_id] ?? 0));
            $e->setAttribute('total_lessons', (int) $course->total_lessons);
        });

        // filters se alag, poore course ka summary
        $summary = Enrollment::where('course_id', $course->id)
            ->selectRaw("COUNT(*) as total, SUM(status = 'active') as active, SUM(completed_at IS NOT NULL) as completed")
            ->first();

        return CourseStudentResource::collection($enrollments)->additional([
            'course'  => [
                'id'            => $course->id,
                'title'         => $course->title,
                'total_lessons' => (int) $course->total_lessons,
            ],
            'summary' => [
                'total_students'     => (int) $summary->total,
                'active_students'    => (int) $summary->active,
                'completed_students' => (int) $summary->completed,
            ],
        ]);
    }
}