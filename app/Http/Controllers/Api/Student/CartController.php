<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Http\Resources\CartItemResource;
use App\Models\CartItem;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private CartService $cart) {}

    public function index(Request $request)
    {
        return $this->respond($request->user());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
        ]);

        $user = $request->user();
        $course = Course::findOrFail($data['course_id']);

        abort_unless($course->status === 'published', 404, 'Course not found.');

        if ((float) $course->selling_price <= 0) {
            return response()->json(['message' => 'Free courses cannot be added to the cart. Enroll directly.'], 422);
        }

        $enrollment = Enrollment::where('user_id', $user->id)->where('course_id', $course->id)->first();

        if ($enrollment) {
            return $enrollment->status === 'active'
                ? response()->json(['message' => 'You already own this course.'], 409)
                : response()->json(['message' => 'Your access to this course was removed. Contact support.'], 403);
        }

        $created = $this->cart->add($user, $course);

        return $this->respond($user, $created ? 201 : 200);
    }

    public function destroy(Request $request, int $courseId)
    {
        $user = $request->user();

        $deleted = CartItem::where('user_id', $user->id)->where('course_id', $courseId)->delete();

        abort_if($deleted === 0, 404, 'This course is not in your cart.');

        return $this->respond($user);
    }

    // hamesha poora cart + totals wapas (frontend ko dobara fetch nahi karna padta)
    private function respond(User $user, int $status = 200)
    {
        $items = $this->cart->items($user);

        return CartItemResource::collection($items)
            ->additional(['summary' => $this->cart->summary($items)])
            ->response()
            ->setStatusCode($status);
    }
}