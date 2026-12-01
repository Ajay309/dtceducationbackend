<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttachmentResource extends JsonResource
{
    // file_url (storage ka path) jaan-boojh ke bahar nahi bhejte. Download sirf signed link se hota h.
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'lesson_id'  => $this->lesson_id,
            'title'      => $this->title,
            'file_size'  => (int) $this->file_size,
            'extension'  => strtolower(pathinfo((string) $this->file_url, PATHINFO_EXTENSION)),
            'created_at' => $this->created_at,
        ];
    }
}