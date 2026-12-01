<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\CourseIndexRequest;
use App\Http\Resources\CourseCardResource;
use App\Http\Resources\PublicCourseResource;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Review;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function index(CourseIndexRequest $request)
    {
        $query = Course::published()->with(['instructor:id,name,avatar', 'category:id,name,slug']);

        if ($term = $request->input('q')) {
            $like = '%' . addcslashes($term, '%_\\') . '%';
            $query->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('subtitle', 'like', $like));
        }

        if ($slug = $request->input('category')) {
            $category = Category::where('slug', $slug)->first();
            // parent category choose karo to uski sub-categories ke courses bhi aayenge
            $ids = $category
                ? Category::where('parent_id', $category->id)->pluck('id')->push($category->id)
                : collect();
            $query->whereIn('category_id', $ids);
        }

        $query->when($request->input('level'), fn ($q, $v) => $q->where('level', $v))
            ->when($request->input('language'), fn ($q, $v) => $q->where('language', $v))
            ->when($request->input('rating'), fn ($q, $v) => $q->where('avg_rating', '>=', $v))
            ->when($request->input('instructor_id'), fn ($q, $v) => $q->where('instructor_id', $v));

        match ($request->input('price')) {
            'free'  => $query->whereRaw('COALESCE(discount_price, price) = 0'),
            'paid'  => $query->whereRaw('COALESCE(discount_price, price) > 0'),
            default => null,
        };

        match ($request->input('sort', 'popular')) {
            'newest'     => $query->orderByDesc('published_at'),
            'rating'     => $query->orderByDesc('avg_rating')->orderByDesc('ratings_count'),
            'price_low'  => $query->orderByRaw('COALESCE(discount_price, price) asc'),
            'price_high' => $query->orderByRaw('COALESCE(discount_price, price) desc'),
            default      => $query->orderByDesc('students_count'),
        };

        return CourseCardResource::collection(
            $query->paginate($request->integer('per_page', 12))->withQueryString()
        );
    }

    public function show(Request $request, string $slug)
    {
        $course = Course::published()
            ->with(['category:id,name,slug', 'instructor.instructorProfile', 'sections.lessons'])
            ->where('slug', $slug)
            ->firstOrFail();

        // route public h, par token aaya ho to user pehchan lete h (Buy / Go to course button ke liye)
        $user = $request->user('sanctum');

        return (new PublicCourseResource($course))->additional(['meta' => [
            'rating_breakdown' => $this->ratingBreakdown($course),
            'is_enrolled' => $user
                ? Enrollment::where('user_id', $user->id)->where('course_id', $course->id)->where('status', 'active')->exists()
                : false,
            'in_cart' => $user
                ? CartItem::where('user_id', $user->id)->where('course_id', $course->id)->exists()
                : false,
        ]]);
    }

    private function ratingBreakdown(Course $course): array
    {
        $counts = Review::where('course_id', $course->id)
            ->where('status', 'visible')
            ->selectRaw('rating, COUNT(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        return collect(range(5, 1))
            ->mapWithKeys(fn ($star) => [(string) $star => (int) ($counts[$star] ?? 0)])
            ->all();
    }
}