<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
  public function toArray(Request $request): array
{
    return [
        'id'          => $this->id,
        'price'       => $this->price,
        'discount'    => $this->discount,
        'final_price' => $this->final_price,
        'course'      => $this->whenLoaded('course', fn () => [
            'id'        => $this->course->id,
            'title'     => $this->course->title,
            'slug'      => $this->course->slug,
            'thumbnail' => $this->course->thumbnail,
        ]),
    ];
}
}
