<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\ReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Jobs\RecalculateRating;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Review;
use App\Services\ProgressService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(ReviewRequest $request, Course $course, ProgressService $progress)
    {
        $user = $request->user();

        $enrolled = Enrollment::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->where('status', 'active')
            ->exists();

        if (! $enrolled) {
            return response()->json(['message' => 'Only enrolled students can review this course.'], 403);
        }

        if (Review::where('user_id', $user->id)->where('course_id', $course->id)->exists()) {
            return response()->json(['message' => 'You have already reviewed this course. Edit your review instead.'], 409);
        }

        $min = (int) config('lms.min_review_progress', 20);

        if ($progress->courseProgress($user->id, $course->id)['percent'] < $min) {
            return response()->json(['message' => "Complete at least {$min}% of the course to leave a review."], 403);
        }

        try {
            $review = Review::create([
                'user_id'   => $user->id,
                'course_id' => $course->id,
                'rating'    => $request->validated('rating'),
                'comment'   => $request->validated('comment'),
            ]);
        } catch (UniqueConstraintViolationException) {
            return response()->json(['message' => 'You have already reviewed this course. Edit your review instead.'], 409);
        }

        RecalculateRating::dispatch($course->id);

        return (new ReviewResource($review->load('user:id,name,avatar')))->response()->setStatusCode(201);
    }

    public function update(ReviewRequest $request, Review $review)
    {
        $this->authorize('update', $review);

        $review->update($request->validated());

        RecalculateRating::dispatch($review->course_id);

        return new ReviewResource($review->load('user:id,name,avatar'));
    }

    public function destroy(Request $request, Review $review)
    {
        $this->authorize('delete', $review);

        $courseId = $review->course_id;
        $review->delete();

        RecalculateRating::dispatch($courseId);

        return response()->noContent();
    }

    public function mine(Request $request, Course $course)
{
    $review = Review::where('user_id', $request->user()->id)
        ->where('course_id', $course->id)
        ->with('user:id,name,avatar')
        ->first();

    return response()->json([
        'review' => $review ? (new ReviewResource($review))->resolve() : null,
        'min_progress' => (int) config('lms.min_review_progress', 20),
    ]);
}
}