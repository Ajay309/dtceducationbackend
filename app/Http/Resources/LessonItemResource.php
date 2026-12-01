<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LessonItemResource extends JsonResource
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
        'section_id'       => $this->section_id,
        'title'            => $this->title,
        'description'      => $this->description,
        'is_free_preview'  => $this->is_free_preview,
        'position'         => $this->position,
        'video_status'     => $this->video_status,
        'has_video'        => ! empty($this->video_id),
        'duration_seconds' => $this->duration_seconds,
        'resources'        => AttachmentResource::collection($this->whenLoaded('resources')),
    ];
}

}
