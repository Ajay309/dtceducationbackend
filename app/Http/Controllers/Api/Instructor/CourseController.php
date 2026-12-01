<?php

namespace App\Http\Controllers\Api\Instructor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Instructor\CourseRequest;
use App\Http\Resources\CourseResource;
use App\Models\Course;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Course::class);
        $user = $request->user();

        $courses = Course::with('category')
            ->when($user->role === 'instructor', fn ($q) => $q->where('instructor_id', $user->id))
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(15);

        return CourseResource::collection($courses);
    }

    public function store(CourseRequest $request)
    {
        $this->authorize('create', Course::class);
        $user = $request->user();
        $data = $request->validated();

        // instructor hamesha apne naam se; admin chahe to kisi aur ke naam se bana sakta h
        $data['instructor_id'] = $user->role === 'admin' ? ($data['instructor_id'] ?? $user->id) : $user->id;
        $data['slug'] = Course::uniqueSlug($data['slug'] ?? $data['title']);
        $data['status'] = 'draft';

        $course = Course::create($data);

        return (new CourseResource($course->load('category')))->response()->setStatusCode(201);
    }

    public function show(Course $course)
    {
        $this->authorize('view', $course);

        return new CourseResource($course->load(['category', 'sections.lessons.resources']));
    }

    public function update(CourseRequest $request, Course $course)
    {
        $this->authorize('update', $course);
        $data = $request->validated();

        unset($data['instructor_id']);   // owner change nahi hoga
        if (array_key_exists('slug', $data) && empty($data['slug'])) {
            unset($data['slug']);
        }

        $course->update($data);

        return new CourseResource($course->fresh('category'));
    }

    public function destroy(Course $course)
    {
        $this->authorize('delete', $course);

        if ($course->enrollments()->exists() || OrderItem::where('course_id', $course->id)->exists()) {
            return response()->json([
                'message' => 'Is course ke orders/students h, delete nahi ho sakta. Archive karna padega.',
            ], 409);
        }

        $course->delete();   // sections, lessons cascade ho jayenge

        return response()->noContent();
    }

    public function thumbnail(Request $request, Course $course)
    {
        $this->authorize('update', $course);

        $request->validate([
            'thumbnail' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $path = $request->file('thumbnail')->store('course-thumbnails', 'public');
        $course->update(['thumbnail' => Storage::disk('public')->url($path)]);

        return new CourseResource($course);
    }
}