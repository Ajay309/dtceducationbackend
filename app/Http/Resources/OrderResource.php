<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
  public function toArray(Request $request): array
{
    return [
        'id'                  => $this->id,
        'status'              => $this->status,
        'subtotal'            => $this->subtotal,
        'discount_amount'     => $this->discount_amount,
        'tax_amount'          => $this->tax_amount,
        'total_amount'        => $this->total_amount,
        'razorpay_order_id'   => $this->razorpay_order_id,
        'razorpay_payment_id' => $this->razorpay_payment_id,
        'paid_at'             => $this->paid_at,
        'created_at'          => $this->created_at,
        'items'               => OrderItemResource::collection($this->whenLoaded('items')),
    ];
}
}
