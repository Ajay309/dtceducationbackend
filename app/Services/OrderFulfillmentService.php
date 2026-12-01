<?php

namespace App\Services;

use App\Jobs\SendReceiptMail;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderFulfillmentService
{
    public function __construct(
        private EnrollmentService $enrollments,
        private CartService $cart,
        private CouponService $coupons,
    ) {}

    /**
     * Order ko paid mark karo aur enrollments banao.
     * Webhook aur verify endpoint dono yahi chalate h, isliye dobara chalana safe h.
     * Return: 'paid' | 'already_processed' | 'amount_mismatch' | 'not_found'
     */
    public function markPaid(string $razorpayOrderId, string $paymentId, int $amountPaise): string
    {
        $paidOrderId = null;

        $result = DB::transaction(function () use ($razorpayOrderId, $paymentId, $amountPaise, &$paidOrderId) {
            // Row lock: webhook aur verify ek saath aayein to doosra yahan ruk kar paid status dekhega
            $order = Order::where('razorpay_order_id', $razorpayOrderId)->lockForUpdate()->first();

            if (! $order) {
                Log::warning('Razorpay payment for unknown order', ['razorpay_order_id' => $razorpayOrderId, 'payment_id' => $paymentId]);

                return 'not_found';
            }

            // Sirf pending ya failed aage badhte h. Failed isliye ki pehli try fail ho aur retry me payment ho jaye
            if (! in_array($order->status, ['pending', 'failed'], true)) {
                return 'already_processed';
            }

            // Razorpay ne jo amount liya wo order ke total se match hona chahiye
            $expected = $this->cart->toCents($order->total_amount);

            if ($amountPaise !== $expected) {
                Log::error('Razorpay amount mismatch', [
                    'order_id'    => $order->id,
                    'expected'    => $expected,
                    'received'    => $amountPaise,
                    'payment_id'  => $paymentId,
                ]);

                return 'amount_mismatch';
            }

            $order->forceFill([
                'status'              => 'paid',
                'razorpay_payment_id' => $paymentId,
                'paid_at'             => now(),
            ])->save();

            foreach ($order->items()->with('course')->get() as $item) {
                if (! $item->course) {
                    Log::error('Paid order has a deleted course', ['order_id' => $order->id, 'order_item_id' => $item->id]);
                    continue;
                }

                $this->enrollments->enroll($order->user, $item->course, $item->id);
            }

            // Coupon ka istemal paid hone ke saath hi ginta h (usi transaction me, ek hi baar)
            $this->coupons->redeem($order);

            $paidOrderId = $order->id;

            return 'paid';
        });

        // Transaction commit hone ke baad receipt queue karo.
        // Mail fail ho to bhi payment aur enrollment safe rehte h.
        if ($result === 'paid' && $paidOrderId) {
            try {
                SendReceiptMail::dispatch($paidOrderId);
            } catch (\Throwable $e) {
                Log::error('Receipt mail failed', ['order_id' => $paidOrderId, 'error' => $e->getMessage()]);
            }
        }

        return $result;
    }

    /** Sirf pending order ko failed karo. Paid order ko kabhi nahi chhedna. */
    public function markFailed(string $razorpayOrderId): void
    {
        Order::where('razorpay_order_id', $razorpayOrderId)
            ->where('status', 'pending')
            ->update(['status' => 'failed']);
    }
}