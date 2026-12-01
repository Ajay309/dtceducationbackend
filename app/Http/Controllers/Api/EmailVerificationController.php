<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\EmailVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmailVerificationController extends Controller
{
    // Public: link kisi bhi device/browser mein khul sakta hai
    public function verify(Request $request, EmailVerificationService $service): JsonResponse
    {
        $data = $request->validate([
            'id'        => ['required', 'integer'],
            'expires'   => ['required', 'integer'],
            'signature' => ['required', 'string', 'size:64'],
        ]);

        return match ($service->verify($data['id'], $data['expires'], $data['signature'])) {
            'verified' => response()->json(['status' => 'verified', 'message' => 'Your email is verified. Welcome aboard!']),
            'already'  => response()->json(['status' => 'already', 'message' => 'Your email was already verified.']),
            'expired'  => response()->json(['status' => 'expired', 'message' => 'This link has expired. Please request a new one.'], 422),
            default    => response()->json(['status' => 'invalid', 'message' => 'This verification link is not valid.'], 422),
        };
    }

    public function resend(Request $request, EmailVerificationService $service): JsonResponse
    {
        $user = $request->user();

        if ($user->email_verified_at) {
            return response()->json(['message' => 'Your email is already verified.']);
        }

        $service->send($user);

        return response()->json(['message' => 'Verification email sent. Please check your inbox.']);
    }
}