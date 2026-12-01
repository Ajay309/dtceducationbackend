<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\LessonResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResourceDownloadController extends Controller
{
    /**
     * Step 1 (login zaroori): access check karke 2 minute ka signed download link do.
     * Browser ke seedhe <a> click me Authorization header nahi jaata, isliye signed link use hota h.
     */
public function link(Request $request, LessonResource $resource): JsonResponse
{
    abort_unless($this->canAccess($request->user(), $resource), 403, 'You do not have access to this resource.');
    abort_unless($this->disk()->exists($resource->file_url), 404, 'This file is no longer available.');

    return response()->json([
        'url' => URL::temporarySignedRoute('resources.download', now()->addMinutes(2), [
            'resource' => $resource->id,
            'u'        => $request->user()->id,
        ]),
        'expires_in' => 120,
    ]);
}

public function download(Request $request, LessonResource $resource): StreamedResponse
{
    // 'u' signature ke andar hai, to koi badal nahi sakta
    $user = User::find((int) $request->query('u'));

    abort_unless(
        $user && ! $user->is_blocked && $this->canAccess($user, $resource),
        403,
        'You do not have access to this resource.'
    );
    abort_unless($this->disk()->exists($resource->file_url), 404, 'This file is no longer available.');

    return $this->disk()->download($resource->file_url, $this->filename($resource), [
        'X-Content-Type-Options' => 'nosniff',
        'Cache-Control'          => 'private, no-store',
    ]);
}

    // Enrolled student, us course ka instructor, ya admin
    private function canAccess(User $user, LessonResource $resource): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $course = $resource->lesson->section->course;

        if ($user->isInstructor() && (int) $course->instructor_id === (int) $user->id) {
            return true;
        }

        return Enrollment::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->where('status', 'active')
            ->exists();
    }

    private function disk()
    {
        return Storage::disk(config('filesystems.resource_disk'));
    }

    // Title + asli extension, aur filename me kharab characters nahi
    private function filename(LessonResource $resource): string
    {
        $extension = strtolower(pathinfo($resource->file_url, PATHINFO_EXTENSION));
        $name = trim(preg_replace('/[^\w\-. ]+/u', '', (string) $resource->title));
        $name = $name !== '' ? $name : 'resource';

        if ($extension !== '' && ! Str::endsWith(Str::lower($name), '.' . $extension)) {
            $name .= '.' . $extension;
        }

        return $name;
    }
}