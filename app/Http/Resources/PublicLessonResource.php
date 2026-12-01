<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicLessonResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
   public function toArray(Request $request): array
{
    return [
        'id'               => $this->id,
        'title'            => $this->title,
        'duration_seconds' => $this->duration_seconds,
        'is_free_preview'  => $this->is_free_preview,
        'position'         => $this->position,
    ];
}
}
