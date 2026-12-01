<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use App\Mail\OrderReceiptMail;
use App\Models\Order;
use Illuminate\Support\Facades\Mail;

class SendReceiptMail implements ShouldQueue
{
    use Queueable; // generated trait lines jaise hain waise hi

    public int $tries = 3;
    public int $backoff = 60;

    public function __construct(public int $orderId) {}

    public function handle(): void
    {
        $order = Order::with(['user', 'items.course'])->find($this->orderId);

        // Sirf paid order ki receipt, aur sirf ek baar
        if (! $order || $order->status !== 'paid' || $order->receipt_sent_at) {
            return;
        }

        Mail::to($order->user->email)->send(new OrderReceiptMail($order));

        $order->forceFill(['receipt_sent_at' => now()])->save();
    }
}
