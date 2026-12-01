<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourseResource;
use App\Models\Course;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    // Wishlist page ke liye: poore course cards
    public function index(Request $request)
    {
        $courses = $request->user()->wishlistCourses()
            ->where('courses.status', 'published')
            ->with(['category', 'instructor'])
            ->orderByPivot('created_at', 'desc')
            ->get();

        return CourseResource::collection($courses);
    }

    // Har page par heart bharne ke liye: sirf ids (halka)
    public function ids(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->idList($request)]);
    }

    public function store(Request $request, int $courseId): JsonResponse
    {
        $course = Course::where('status', 'published')->findOrFail($courseId);

        $request->user()->wishlistCourses()->syncWithoutDetaching([$course->id]);

        return response()->json([
            'message' => 'Added to wishlist.',
            'data'    => $this->idList($request),
        ], 201);
    }

    public function destroy(Request $request, int $courseId): JsonResponse
    {
        $request->user()->wishlistCourses()->detach($courseId);

        return response()->json([
            'message' => 'Removed from wishlist.',
            'data'    => $this->idList($request),
        ]);
    }

    private function idList(Request $request)
    {
        return $request->user()->wishlistCourses()->pluck('courses.id')->values();
    }
}