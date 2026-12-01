<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CouponService
{
    public function __construct(private CartService $cart) {}

    /**
     * Coupon check karo aur discount nikalo. Sab amount paise me.
     * $totalCents = course ke discount ke baad ka total.
     * Galat coupon par 422 (errors.coupon_code) phenkta h.
     *
     * @return array{coupon: Coupon, discount: int}
     */
    public function apply(User $user, string $code, int $totalCents, int $minPayableCents = 100): array
    {
        $coupon = Coupon::where('code', Str::upper(trim($code)))->first();

        if (! $coupon || ! $coupon->is_active) {
            $this->fail('This coupon code is not valid.');
        }
        if ($coupon->starts_at && $coupon->starts_at->isFuture()) {
            $this->fail('This coupon is not active yet.');
        }
        if ($coupon->expires_at && $coupon->expires_at->isPast()) {
            $this->fail('This coupon has expired.');
        }
        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            $this->fail('This coupon has been fully used.');
        }

        $usedByUser = CouponRedemption::where('coupon_id', $coupon->id)->where('user_id', $user->id)->count();
        if ($usedByUser >= $coupon->per_user_limit) {
            $this->fail('You have already used this coupon.');
        }

        if ($coupon->min_order_amount !== null && $totalCents < $this->cart->toCents($coupon->min_order_amount)) {
            $this->fail('This coupon needs a minimum order of Rs. ' . number_format((float) $coupon->min_order_amount, 2) . '.');
        }

        $discount = $coupon->type === 'percent'
            ? (int) floor($totalCents * (float) $coupon->value / 100)
            : $this->cart->toCents($coupon->value);

        if ($coupon->type === 'percent' && $coupon->max_discount !== null) {
            $discount = min($discount, $this->cart->toCents($coupon->max_discount));
        }

        // Discount ke baad bhi Razorpay ka minimum amount bacha rehna chahiye
        $discount = min($discount, $totalCents - $minPayableCents);

        if ($discount <= 0) {
            $this->fail('This coupon cannot be used on this order.');
        }

        return ['coupon' => $coupon, 'discount' => $discount];
    }

    /**
     * Coupon ke discount ko items me unki keemat ke hisaab se baanto (paise me).
     * Bacha hua paisa sabse bade item se shuru karke ek-ek paise baant dete h.
     *
     * @param  int[]  $finals
     * @return int[]
     */
    public function allocate(array $finals, int $discount): array
    {
        $finals = array_values($finals);
        $sum = array_sum($finals);

        if ($discount <= 0 || $sum <= 0) {
            return array_fill(0, count($finals), 0);
        }

        $shares = array_map(fn ($final) => (int) floor($final * $discount / $sum), $finals);
        $left = $discount - array_sum($shares);

        $order = array_keys($finals);
        usort($order, fn ($a, $b) => $finals[$b] <=> $finals[$a]);

        foreach ($order as $i) {
            if ($left <= 0) {
                break;
            }
            $shares[$i]++;
            $left--;
        }

        return $shares;
    }

    /**
     * Order paid hone par chalta h (markPaid ke transaction ke andar).
     * order_id unique h, isliye webhook aur verify dono aaye to bhi ek hi baar ginta h.
     */
    public function redeem(Order $order): void
    {
        if (! $order->coupon_id) {
            return;
        }

        $coupon = Coupon::lockForUpdate()->find($order->coupon_id);
        if (! $coupon) {
            return;
        }

        $redemption = CouponRedemption::firstOrCreate(
            ['order_id' => $order->id],
            ['coupon_id' => $coupon->id, 'user_id' => $order->user_id, 'discount_amount' => $order->coupon_discount]
        );

        if ($redemption->wasRecentlyCreated) {
            $coupon->increment('used_count');
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['coupon_code' => [$message]]);
    }
}