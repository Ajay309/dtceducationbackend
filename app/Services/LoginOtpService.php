<?php

namespace App\Services;

use App\Exceptions\OtpException;
use App\Mail\LoginOtpMail;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class LoginOtpService
{
    private const TTL_MINUTES = 10;
    private const MAX_ATTEMPTS = 5;
    private const MAX_RESENDS = 3;
    private const RESEND_COOLDOWN = 60; // seconds

    public function enabled(): bool
    {
        return (bool) config('lms.login_otp');
    }

    public function mask(string $email): string
    {
        [$name, $domain] = explode('@', $email, 2);
        return Str::substr($name, 0, 1) . str_repeat('*', max(2, strlen($name) - 1)) . '@' . $domain;
    }

    /** Code banao, mail bhejo, challenge return karo. */
    public function issue(User $user): string
    {
        DB::table('login_otps')->where('user_id', $user->id)->delete();

        $challenge = Str::random(64);
        $code = $this->newCode();

        $id = DB::table('login_otps')->insertGetId([
            'user_id'        => $user->id,
            'challenge_hash' => hash('sha256', $challenge),
            'code_hash'      => $this->hashCode($code),
            'last_sent_at'   => now(),
            'expires_at'     => now()->addMinutes(self::TTL_MINUTES),
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        try {
            $this->send($user, $code);
        } catch (\Throwable $e) {
            DB::table('login_otps')->where('id', $id)->delete();
            throw $e;
        }

        return $challenge;
    }

    public function resend(string $challenge): void
    {
        $row = $this->find($challenge);

        if ($row->resends >= self::MAX_RESENDS) {
            DB::table('login_otps')->where('id', $row->id)->delete();
            throw new OtpException('Resend limit reached. Please sign in again.', 429, true);
        }

        $elapsed = now()->timestamp - Carbon::parse($row->last_sent_at)->timestamp;
        if ($elapsed < self::RESEND_COOLDOWN) {
            $wait = self::RESEND_COOLDOWN - $elapsed;
            throw new OtpException("Please wait {$wait} seconds before requesting a new code.", 429);
        }

        $user = User::find($row->user_id);
        if (! $user || $user->status === 'blocked') {
            throw new OtpException('Account unavailable.', 403, true);
        }

        $code = $this->newCode();
        $this->send($user, $code);

        DB::table('login_otps')->where('id', $row->id)->update([
            'code_hash'    => $this->hashCode($code),
            'attempts'     => 0,
            'resends'      => $row->resends + 1,
            'last_sent_at' => now(),
            'expires_at'   => now()->addMinutes(self::TTL_MINUTES),
            'updated_at'   => now(),
        ]);
    }

    public function verify(string $challenge, string $code): User
    {
        $row = $this->find($challenge);

        // atomic attempt counter: 5 se zyada guess nahi
        $ok = DB::table('login_otps')
            ->where('id', $row->id)
            ->where('attempts', '<', self::MAX_ATTEMPTS)
            ->increment('attempts');

        if (! $ok) {
            DB::table('login_otps')->where('id', $row->id)->delete();
            throw new OtpException('Too many wrong attempts. Please sign in again.', 429, true);
        }

        if (! hash_equals($row->code_hash, $this->hashCode($code))) {
            $left = self::MAX_ATTEMPTS - ($row->attempts + 1);
            throw new OtpException(
                $left > 0 ? "Incorrect code. {$left} attempt(s) left." : 'Incorrect code. Please sign in again.',
                422,
                $left <= 0
            );
        }

        $user = User::find($row->user_id);
        DB::table('login_otps')->where('id', $row->id)->delete();

        if (! $user || $user->status === 'blocked') {
            throw new OtpException('Account unavailable.', 403, true);
        }

        return $user;
    }

    private function find(string $challenge): object
    {
        $row = DB::table('login_otps')->where('challenge_hash', hash('sha256', $challenge))->first();

        if (! $row || Carbon::parse($row->expires_at)->isPast()) {
            if ($row) {
                DB::table('login_otps')->where('id', $row->id)->delete();
            }
            throw new OtpException('This code has expired. Please sign in again.', 401, true);
        }

        return $row;
    }

    private function send(User $user, string $code): void
    {
        // Mail queue me nahi, seedha jaati h (OTP me delay nahi chalega)
        Mail::to($user->email)->send(new LoginOtpMail($user->name, $code, self::TTL_MINUTES));
    }

    private function newCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    private function hashCode(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }
}