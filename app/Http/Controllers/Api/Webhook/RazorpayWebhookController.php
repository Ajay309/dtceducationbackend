<?php

namespace App\Http\Controllers\Api\Webhook;

use App\Http\Controllers\Controller;
use App\Services\OrderFulfillmentService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class RazorpayWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        PaymentService $payments,
        OrderFulfillmentService $fulfillment
    ): JsonResponse {
        // IMPORTANT: raw body hi use karna, json decode karke re-encode karoge to signature fail hoga
        $rawBody = $request->getContent();

        if (! $payments->verifySignature($rawBody, $request->header('X-Razorpay-Signature'))) {
            Log::warning('Razorpay webhook: invalid signature', ['ip' => $request->ip()]);
            return response()->json(['message' => 'Invalid signature'], 400);
        }

        $payload = json_decode($rawBody, true);
        $event = $payload['event'] ?? null;
        $payment = $payload['payload']['payment']['entity'] ?? [];

        $razorpayOrderId = $payment['order_id'] ?? null;
        $paymentId = $payment['id'] ?? null;

        if (! $razorpayOrderId || ! $paymentId) {
            // valid signature but hamare kaam ka event nahi
            return response()->json(['status' => 'ignored']);
        }

        switch ($event) {
            case 'payment.captured':
            case 'order.paid':
                $result = $fulfillment->markPaid(
                    $razorpayOrderId,
                    $paymentId,
                    (int) ($payment['amount'] ?? 0)
                );
                break;

            case 'payment.failed':
                $fulfillment->markFailed($razorpayOrderId);
                $result = 'failed_marked';
                break;

            default:
                $result = 'ignored';
        }

        // 200 bhejna zaroori hai warna Razorpay baar-baar retry karega.
        // Koi exception aayi to Laravel 500 dega aur Razorpay retry karega, jo hume chahiye.
        return response()->json(['status' => $result]);
    }
}