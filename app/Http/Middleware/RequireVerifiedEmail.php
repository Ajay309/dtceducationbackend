<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireVerifiedEmail
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            config('lms.require_verified_email')
            && $user
            && ! in_array($user->role, ['admin', 'instructor'], true)
            && ! $user->email_verified_at
        ) {
            return response()->json([
                'message' => 'Please verify your email before continuing. Check your inbox or resend the link.',
                'code'    => 'email_not_verified',
            ], 403);
        }

        return $next($request);
    }
}