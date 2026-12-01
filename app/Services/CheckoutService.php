<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class CheckoutService
{
    private const MIN_PAISE = 100;   // Razorpay ka minimum Rs. 1

    public function __construct(
        private CartService $cart,
        private PaymentService $payments,
        private CouponService $coupons,
    ) {}

    /** @return array{order: Order, reused: bool, skipped: array} */
    public function checkout(User $user, ?int $courseId, ?string $couponCode = null): array
    {
        // double-click par do orders na bane, isliye user-wise lock
        return Cache::lock("checkout:{$user->id}", 20)
            ->block(5, fn () => $this->process($user, $courseId, $couponCode));
    }

    private function process(User $user, ?int $courseId, ?string $couponCode): array
    {
        [$courses, $skipped] = $courseId ? $this->buyNow($user, $courseId) : $this->fromCart($user);

        // price hamesha database se, client se kuch nahi
        $lines = $courses->map(fn (Course $c) => [
            'course' => $c,
            'price'  => $this->cart->toCents($c->price),
            'final'  => $this->cart->toCents($c->selling_price),
        ]);

        $subtotal = (int) $lines->sum('price');
        $total    = (int) $lines->sum('final');
        $discount = $subtotal - $total;     // sirf course ka apna discount

        if ($total < self::MIN_PAISE) {
            throw ValidationException::withMessages(['cart' => ['Order total is too low.']]);
        }

        // Coupon course ke discount ke baad ke total par lagta h. Galat coupon par 422 aata h.
        $coupon = null;
        $couponDiscount = 0;

        if (filled($couponCode)) {
            $applied = $this->coupons->apply($user, $couponCode, $total, self::MIN_PAISE);
            $coupon = $applied['coupon'];
            $couponDiscount = $applied['discount'];
        }

        $payable = $total - $couponDiscount;   // customer ko jo dena h (Razorpay yahi lega)

        // wahi items, wahi coupon, wahi amount, 30 min ke andar: purana order wapas do
        if ($existing = $this->findReusable($user, $lines, $payable, $coupon?->id)) {
            return ['order' => $existing->load('items.course:id,title,slug'), 'reused' => true, 'skipped' => $skipped];
        }

        $order = DB::transaction(function () use ($user, $lines, $subtotal, $discount, $payable, $coupon, $couponDiscount) {
            $order = Order::create([
                'user_id'         => $user->id,
                'subtotal'        => $this->cart->money($subtotal),
                'discount_amount' => $this->cart->money($discount),
                'coupon_id'       => $coupon?->id,
                'coupon_code'     => $coupon?->code,
                'coupon_discount' => $this->cart->money($couponDiscount),
                'tax_amount'      => '0.00',   // GST baad me (prices abhi inclusive maane h)
                'total_amount'    => $this->cart->money($payable),
                'status'          => 'pending',
            ]);

            // Coupon ka discount har course par uski keemat ke hisaab se baanta jata h
            $shares = $this->coupons->allocate($lines->pluck('final')->all(), $couponDiscount);

            foreach ($lines->values() as $i => $line) {
                $order->items()->create([
                    'course_id'       => $line['course']->id,
                    'price'           => $this->cart->money($line['price']),
                    'discount'        => $this->cart->money($line['price'] - $line['final']),
                    'final_price'     => $this->cart->money($line['final']),
                    'coupon_discount' => $this->cart->money($shares[$i] ?? 0),
                ]);
            }

            return $order;
        });

        // HTTP call transaction ke bahar
        try {
            $razorpayId = $this->payments->createOrder($payable, "order_{$order->id}", [
                'order_id' => (string) $order->id,
                'user_id'  => (string) $user->id,
            ]);
        } catch (Throwable $e) {
            $order->update(['status' => 'failed']);
            throw $e;
        }

        $order->update(['razorpay_order_id' => $razorpayId]);

        return ['order' => $order->load('items.course:id,title,slug'), 'reused' => false, 'skipped' => $skipped];
    }

    private function fromCart(User $user): array
    {
        $items = $this->cart->items($user);
        $available = $items->filter(fn ($i) => $i->available);

        if ($available->isEmpty()) {
            throw ValidationException::withMessages(['cart' => ['Your cart has no purchasable courses.']]);
        }

        $skipped = $items->reject(fn ($i) => $i->available)
            ->map(fn ($i) => [
                'course_id' => $i->course_id,
                'title'     => $i->course->title,
                'reason'    => $i->unavailable_reason,
            ])->values()->all();

        return [$available->map(fn ($i) => $i->course)->values(), $skipped];
    }

    private function buyNow(User $user, int $courseId): array
    {
        $course = Course::find($courseId);

        abort_unless($course && $course->status === 'published', 404, 'Course not found.');

        if ($this->cart->toCents($course->selling_price) <= 0) {
            throw ValidationException::withMessages(['course_id' => ['This is a free course. Enroll directly.']]);
        }

        $enrollment = Enrollment::where('user_id', $user->id)->where('course_id', $course->id)->first();

        if ($enrollment) {
            abort($enrollment->status === 'active' ? 409 : 403, $enrollment->status === 'active'
                ? 'You already own this course.'
                : 'Your access to this course was removed. Contact support.');
        }

        return [collect([$course]), []];
    }

    private function findReusable(User $user, Collection $lines, int $payable, ?int $couponId): ?Order
    {
        $ids = $lines->map(fn ($l) => (int) $l['course']->id)->sort()->values()->all();

        return Order::where('user_id', $user->id)
            ->where('status', 'pending')
            ->whereNotNull('razorpay_order_id')
            ->where('created_at', '>=', now()->subMinutes(30))
            ->with('items')
            ->latest('id')
            ->get()
            ->first(fn (Order $o) => $this->cart->toCents($o->total_amount) === $payable
                && ($o->coupon_id ? (int) $o->coupon_id : null) === $couponId
                && $o->items->pluck('course_id')->map(fn ($v) => (int) $v)->sort()->values()->all() === $ids);
    }
}