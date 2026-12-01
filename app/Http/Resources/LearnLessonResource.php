<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LearnLessonResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
  public function toArray(Request $request): array
{
    $progress = $this->relationLoaded('progress') ? $this->progress->first() : null;

    return [
        'id'               => $this->id,
        'title'            => $this->title,
        'description'      => $this->description,
        'duration_seconds' => $this->duration_seconds,
        'is_free_preview'  => $this->is_free_preview,
        'position'         => $this->position,
        'video_ready'      => $this->video_status === 'ready',
        'is_completed'     => (bool) $progress?->is_completed,
        'watched_seconds'  => (int) ($progress?->watched_seconds ?? 0),
        'resources'        => AttachmentResource::collection($this->whenLoaded('resources')),
    ];
}
}
