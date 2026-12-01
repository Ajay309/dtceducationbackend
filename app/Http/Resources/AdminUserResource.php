<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminUserResource extends JsonResource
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
        'name' => $this->name,
        'email' => $this->email,
        'phone' => $this->phone,
        'role' => $this->role,
        'is_blocked' => (bool) $this->is_blocked,
        'paid_orders_count' => $this->whenCounted('paid_orders'),
        'enrollments_count' => $this->whenCounted('enrollments'),
        'created_at' => $this->created_at,
    ];
}
}
