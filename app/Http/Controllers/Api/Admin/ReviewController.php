<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminReviewResource;
use App\Jobs\RecalculateRating;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'course_id' => ['sometimes', 'integer'],
            'hidden' => ['sometimes', 'boolean'],
            'rating' => ['sometimes', 'integer', 'between:1,5'],
            'q' => ['sometimes', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);

        $reviews = Review::with(['user:id,name,email', 'course:id,title,slug'])
            ->when($request->filled('course_id'), fn ($q) => $q->where('course_id', $request->integer('course_id')))
            ->when($request->filled('hidden'), fn ($q) => $q->where('is_hidden', $request->boolean('hidden')))
            ->when($request->filled('rating'), fn ($q) => $q->where('rating', $request->integer('rating')))
            ->when($request->filled('q'), fn ($q) => $q->where('comment', 'like', '%' . $request->q . '%'))
            ->latest('id')
            ->paginate($request->integer('per_page', 20));

        return AdminReviewResource::collection($reviews);
    }

    /** PATCH body: {"hidden": true} ya {"hidden": false}. Body na ho to hide ho jati h. */
    public function hide(Request $request, Review $review)
    {
        $request->validate(['hidden' => ['sometimes', 'boolean']]);

        $hidden = $request->boolean('hidden', true);

        $review->update(['is_hidden' => $hidden]);

        // Rating hamesha scratch se calculate hoti h, isliye dobara dispatch karna safe h
        RecalculateRating::dispatch($review->course_id);

        return new AdminReviewResource($review->load(['user:id,name,email', 'course:id,title,slug']));
    }
}