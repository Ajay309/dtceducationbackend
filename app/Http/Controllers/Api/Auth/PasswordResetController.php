<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    public function forgot(ForgotPasswordRequest $request)
    {
        try {
            Password::sendResetLink($request->only('email'));
        } catch (\Throwable $e) {
            report($e); // mail fail ho to bhi user ko same response
        }

        // Hamesha same message: email registered hai ya nahi, ye leak nahi hona chahiye
        return response()->json([
            'message' => 'If this email is registered, a password reset link has been sent.',
        ]);
    }

    public function reset(ResetPasswordRequest $request)
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password'       => Hash::make($password),
                    'remember_token' => Str::random(60),
                ]);

                // Reset link inbox se aaya = email ownership proved
                if (! $user->email_verified_at) {
                    $user->email_verified_at = now();
                }

                $user->save();

                // Sab purane login/tokens kill (agar kisi ne password churaya tha)
                $user->tokens()->delete();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return response()->json(['message' => 'Password reset successful. Please login.']);
        }

        return response()->json([
            'message' => 'This reset link is invalid or has expired.',
            'errors'  => ['token' => ['This reset link is invalid or has expired.']],
        ], 422);
    }
}