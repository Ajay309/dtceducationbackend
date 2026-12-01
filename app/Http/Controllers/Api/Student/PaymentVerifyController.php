<?php

namespace App\Http\Controllers\Api\Student;

use App\Exceptions\PaymentGatewayException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderFulfillmentService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentVerifyController extends Controller
{
    /**
     * Checkout popup ke success ke turant baad frontend yahan proof bhejta h,
     * taaki order webhook ka intezaar kiye bina paid ho sake.
     * Webhook baad me aaye to markPaid 'already_processed' dega, kuch dobara nahi hoga.
     *
     * Response: { status: 'paid' | 'pending' }
     */
    public function __invoke(
        Request $request,
        Order $order,
        PaymentService $payments,
        OrderFulfillmentService $fulfillment
    ): JsonResponse {
        // Dusre student ke order ka pata na chale
        abort_unless($order->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'razorpay_order_id'   => ['required', 'string', 'max:100'],
            'razorpay_payment_id' => ['required', 'string', 'max:100'],
            'razorpay_signature'  => ['required', 'string', 'max:255'],
        ]);

        // Webhook pehle aa chuka ho to kuch karna nahi
        if ($order->status === 'paid') {
            return response()->json(['status' => 'paid']);
        }

        if (blank($order->razorpay_order_id) || ! hash_equals($order->razorpay_order_id, $data['razorpay_order_id'])) {
            return response()->json(['message' => 'This payment does not belong to this order.'], 422);
        }

        if (! $payments->verifyPaymentSignature($data['razorpay_order_id'], $data['razorpay_payment_id'], $data['razorpay_signature'])) {
            Log::warning('Razorpay verify: invalid signature', ['order_id' => $order->id, 'user_id' => $request->user()->id]);

            return response()->json(['message' => 'Payment could not be verified.'], 422);
        }

        // Signature sahi h. Ab amount aur status Razorpay se hi lo
        try {
            $payment = $payments->fetchPayment($data['razorpay_payment_id']);
        } catch (PaymentGatewayException) {
            // Razorpay tak nahi pahunche: frontend polling chalti rahe, webhook bhi confirm kar sakta h
            return response()->json(['status' => 'pending']);
        }

        if (($payment['order_id'] ?? null) !== $order->razorpay_order_id) {
            return response()->json(['message' => 'This payment does not belong to this order.'], 422);
        }

        // authorized = abhi capture nahi hua. Captured hone par webhook ya agli verify paid karegi
        if (($payment['status'] ?? null) !== 'captured') {
            return response()->json(['status' => 'pending']);
        }

        $fulfillment->markPaid($order->razorpay_order_id, $payment['id'], (int) ($payment['amount'] ?? 0));

        return response()->json(['status' => $order->fresh()->status === 'paid' ? 'paid' : 'pending']);
    }
}