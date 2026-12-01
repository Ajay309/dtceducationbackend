<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use App\Models\Course;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request, string $slug)
    {
        $course = Course::published()->where('slug', $slug)->firstOrFail();

        $reviews = $course->reviews()
            ->where('status', 'visible')
            ->with('user:id,name,avatar')
            ->when($request->integer('rating'), fn ($q, $r) => $q->where('rating', $r))
            ->latest()
            ->paginate(10);

        return ReviewResource::collection($reviews);
    }
}