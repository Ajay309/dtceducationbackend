<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CouponResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'code'             => $this->code,
            'description'      => $this->description,
            'type'             => $this->type,
            'value'            => (float) $this->value,
            'max_discount'     => $this->max_discount !== null ? (float) $this->max_discount : null,
            'min_order_amount' => $this->min_order_amount !== null ? (float) $this->min_order_amount : null,
            // datetime-local input ke format me (app ke timezone me), taaki form me seedha bhar jaye
            'starts_at'        => $this->starts_at?->format('Y-m-d\TH:i'),
            'expires_at'       => $this->expires_at?->format('Y-m-d\TH:i'),
            'usage_limit'      => $this->usage_limit,
            'per_user_limit'   => $this->per_user_limit,
            'used_count'       => $this->used_count,
            'is_active'        => $this->is_active,
            'status'           => $this->status(),
            'created_at'       => $this->created_at,
        ];
    }
}