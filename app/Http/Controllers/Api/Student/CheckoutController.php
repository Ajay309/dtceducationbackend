<?php

namespace App\Http\Controllers\Api\Student;

use App\Exceptions\PaymentGatewayException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\CheckoutRequest;
use App\Services\CartService;
use App\Services\CheckoutService;
use Illuminate\Contracts\Cache\LockTimeoutException;

class CheckoutController extends Controller
{
    public function __invoke(CheckoutRequest $request, CheckoutService $checkout, CartService $cart)
    {
        $user = $request->user();

        try {
            $result = $checkout->checkout(
                $user,
                $request->integer('course_id') ?: null,
                $request->input('coupon_code')
            );
        } catch (LockTimeoutException) {
            return response()->json(['message' => 'Another checkout is in progress. Please wait a moment.'], 429);
        } catch (PaymentGatewayException) {
            return response()->json(['message' => 'Payment gateway is not available right now. Please try again in a moment.'], 502);
        }

        $order = $result['order'];

        return response()->json(['data' => [
            'order_id'          => $order->id,
            'razorpay_order_id' => $order->razorpay_order_id,
            'razorpay_key_id'   => config('services.razorpay.key_id'),   // public key, frontend popup ke liye
            'amount'            => $cart->toCents($order->total_amount),  // paise (Razorpay checkout yahi leta h)
            'currency'          => 'INR',
            'summary'           => [
                'subtotal'        => $order->subtotal,
                'discount'        => $order->discount_amount,     // course ka apna discount
                'coupon_code'     => $order->coupon_code,
                'coupon_discount' => $order->coupon_discount,
                'tax'             => $order->tax_amount,
                'total'           => $order->total_amount,        // coupon ke baad jo dena h
            ],
            'items'   => $order->items->map(fn ($i) => [
                'course_id'   => $i->course_id,
                'title'       => $i->course->title,
                'price'       => $i->price,
                'final_price' => $i->final_price,
            ])->values(),
            'skipped' => $result['skipped'],   // cart ke jo courses chhod diye (reason ke saath)
            'prefill' => ['name' => $user->name, 'email' => $user->email, 'contact' => $user->phone],
        ]], $result['reused'] ? 200 : 201);
    }
}