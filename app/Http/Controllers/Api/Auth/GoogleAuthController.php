<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Google\Client as GoogleClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['credential' => ['required', 'string', 'max:4096']]);

        $payload = $this->verify($data['credential']);

        if (! $payload || empty($payload['sub']) || empty($payload['email'])) {
            return response()->json(['message' => 'Google sign-in failed. Please try again.'], 401);
        }

        if (empty($payload['email_verified'])) {
            return response()->json(['message' => 'Your Google email is not verified.'], 422);
        }

        $email = Str::lower($payload['email']);
        $googleId = $payload['sub'];

        $user = User::where('google_id', $googleId)->first() ?? User::where('email', $email)->first();

        if ($user) {
            if ($user->role !== 'student') {
                return response()->json(['message' => 'Google sign-in is only for students. Please log in with your email and password.'], 403);
            }
            if ($user->status === 'blocked') {
                return response()->json(['message' => 'Your account has been blocked. Please contact support.'], 403);
            }
            if ($user->google_id && $user->google_id !== $googleId) {
                return response()->json(['message' => 'This email is linked to a different Google account.'], 403);
            }

            // Pehle se bani, par unverified email wali account: kisi ne victim ka email daal ke
            // apna password rakha ho sakta h. Google se asli malik aaya, to purana password aur tokens khatam.
            if (! $user->email_verified_at) {
                $user->forceFill(['password' => Hash::make(Str::random(40)), 'email_verified_at' => now()]);
                $user->tokens()->delete();
            }

            if (! $user->google_id) {
                $user->google_id = $googleId;
            }
            $user->save();
        } else {
            $user = new User();
            $user->forceFill([
                'name'              => Str::limit($payload['name'] ?? Str::before($email, '@'), 100, ''),
                'email'             => $email,
                'password'          => Hash::make(Str::random(40)), // kabhi use nahi hoga; chaho to Forgot password se set kar sakte h
                'role'              => 'student',
                'status'            => 'active',
                'email_verified_at' => now(),
                'google_id'         => $googleId,
            ])->save();
        }

        $token = $user->createToken('google')->plainTextToken;

        return response()->json(['user' => new UserResource($user), 'token' => $token]);
    }

    private function verify(string $credential): ?array
    {
        $clientId = config('services.google.client_id');
        if (! $clientId) {
            report(new \RuntimeException('GOOGLE_CLIENT_ID is not set.'));

            return null;
        }

        try {
            // Signature, aud (tumhara client id), iss aur expiry sab ye library check karti h
            $payload = (new GoogleClient(['client_id' => $clientId]))->verifyIdToken($credential);

            return is_array($payload) ? $payload : null;
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }
}