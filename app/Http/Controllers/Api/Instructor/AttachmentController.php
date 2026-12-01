<?php

namespace App\Http\Controllers\Api\Instructor;

use App\Http\Controllers\Controller;
use App\Http\Resources\AttachmentResource;
use App\Models\Lesson;
use App\Models\LessonResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AttachmentController extends Controller
{
    public function index(Lesson $lesson)
    {
        $this->authorize('view', $lesson->section->course);

        return AttachmentResource::collection($lesson->resources);
    }

    public function store(Request $request, Lesson $lesson)
    {
        $this->authorize('update', $lesson->section->course);

        $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'file'  => ['required', 'file', 'mimes:pdf,zip,doc,docx,ppt,pptx,xls,xlsx,txt,csv', 'max:20480'],
        ]);

        $file = $request->file('file');
        $size = $file->getSize();
        $path = $file->store("lesson-resources/{$lesson->id}", config('filesystems.resource_disk'));

        // file_url me path rakhte h (public URL nahi). Download enrolled-check ke saath baad me aayega.
        $resource = $lesson->resources()->create([
            'title'     => $request->input('title') ?: $file->getClientOriginalName(),
            'file_url'  => $path,
            'file_size' => $size,
        ]);

        return (new AttachmentResource($resource))->response()->setStatusCode(201);
    }

    public function destroy(LessonResource $resource)
    {
        $this->authorize('update', $resource->lesson->section->course);

        Storage::disk(config('filesystems.resource_disk'))->delete($resource->file_url);
        $resource->delete();

        return response()->noContent();
    }
}