<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function updateAvatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'], // 2 MB, SVG nahi
        ]);

        $user = $request->user();
        $old = $user->avatar;

        $path = $request->file('avatar')->store('avatars', 'public');
        $user->forceFill(['avatar' => $path])->save();

        $this->deleteFile($old);

        return response()->json([
            'message' => 'Photo updated.',
            'data'    => ['avatar' => $this->url($path)],
        ]);
    }

    public function destroyAvatar(Request $request): JsonResponse
    {
        $user = $request->user();
        $old = $user->avatar;

        $user->forceFill(['avatar' => null])->save();
        $this->deleteFile($old);

        return response()->json(['message' => 'Photo removed.', 'data' => ['avatar' => null]]);
    }

    private function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return str_starts_with($path, 'http') ? $path : asset('storage/' . $path);
    }

    private function deleteFile(?string $path): void
    {
        if ($path && ! str_starts_with($path, 'http')) {
            Storage::disk('public')->delete($path);
        }
    }
}