<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
  public function toArray(Request $request): array
{
    return [
        'id'                 => $this->id,
        'added_at'           => $this->created_at,
        'available'          => (bool) $this->available,
        'unavailable_reason' => $this->unavailable_reason,
        'course'             => new CourseCardResource($this->course),
    ];
}
}
