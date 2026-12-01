<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminReviewResource extends JsonResource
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
        'rating' => $this->rating,
        'comment' => $this->comment,   // raw text, frontend HTML render na kare
        'is_hidden' => (bool) $this->is_hidden,
        'created_at' => $this->created_at,
        'user' => $this->whenLoaded('user', fn () => [
            'id' => $this->user->id,
            'name' => $this->user->name,
            'email' => $this->user->email,
        ]),
        'course' => $this->whenLoaded('course', fn () => [
            'id' => $this->course->id,
            'title' => $this->course->title,
            'slug' => $this->course->slug,
        ]),
    ];
}
}
