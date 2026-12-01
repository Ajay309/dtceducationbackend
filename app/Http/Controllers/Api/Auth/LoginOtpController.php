<?php

namespace App\Http\Controllers\Api\Auth;

use App\Exceptions\OtpException;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;   // jo namespace tumhare GoogleAuthController me h wahi rakho
use App\Services\LoginOtpService;
use Illuminate\Http\Request;

class LoginOtpController extends Controller
{
    public function verify(Request $request, LoginOtpService $otp)
    {
        $data = $request->validate([
            'challenge' => ['required', 'string', 'size:64'],
            'code'      => ['required', 'digits:6'],
        ]);

        try {
            $user = $otp->verify($data['challenge'], $data['code']);
        } catch (OtpException $e) {
            return response()->json(['message' => $e->getMessage(), 'expired' => $e->expired], $e->status);
        }

        $token = $user->createToken('web')->plainTextToken; // AuthController::login me jo token name h wahi rakho

        return response()->json(['user' => new UserResource($user), 'token' => $token]);
    }

    public function resend(Request $request, LoginOtpService $otp)
    {
        $data = $request->validate(['challenge' => ['required', 'string', 'size:64']]);

        try {
            $otp->resend($data['challenge']);
        } catch (OtpException $e) {
            return response()->json(['message' => $e->getMessage(), 'expired' => $e->expired], $e->status);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['message' => 'Could not send the code. Please try again.'], 503);
        }

        return response()->json(['message' => 'A new code has been sent.']);
    }
}