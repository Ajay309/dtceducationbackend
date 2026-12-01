<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminOrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
  public function toArray(Request $request): array
{
    return [
        'id' => $this->id,
        'status' => $this->status,
        'subtotal' => $this->subtotal,
        'discount_amount' => $this->discount_amount,
        'tax_amount' => $this->tax_amount,
        'total_amount' => $this->total_amount,
        'razorpay_order_id' => $this->razorpay_order_id,
        'razorpay_payment_id' => $this->razorpay_payment_id,
        'paid_at' => $this->paid_at ? \Carbon\Carbon::parse($this->paid_at)->toIso8601String() : null,
        'receipt_sent_at' => $this->receipt_sent_at ? \Carbon\Carbon::parse($this->receipt_sent_at)->toIso8601String() : null,
        'created_at' => $this->created_at,
        'user' => $this->whenLoaded('user', fn () => [
            'id' => $this->user->id,
            'name' => $this->user->name,
            'email' => $this->user->email,
        ]),
        'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($i) => [
            'id' => $i->id,
            'course_id' => $i->course_id,
            'title' => $i->course->title ?? null,
            'price' => $i->price,
            'discount' => $i->discount,
            'final_price' => $i->final_price,
        ])->values()),
    ];
}
}
