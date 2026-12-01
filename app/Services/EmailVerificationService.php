<?php

namespace App\Services;

use App\Mail\VerifyEmailMail;
use App\Mail\WelcomeMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class EmailVerificationService
{
    private const TTL_HOURS = 24;

    public function send(User $user): void
    {
        if ($user->email_verified_at) {
            return;
        }

        $this->safe(fn () => Mail::to($user->email)->send(new VerifyEmailMail($user, $this->url($user))));
    }

    public function url(User $user): string
    {
        $expires = now()->addHours(self::TTL_HOURS)->timestamp;

        $query = http_build_query([
            'id'        => $user->id,
            'expires'   => $expires,
            'signature' => $this->signature($user, $expires),
        ]);

        return rtrim(config('lms.frontend_url'), '/') . '/verify-email?' . $query;
    }

    public function signature(User $user, int $expires): string
    {
        // email bhi signature mein hai, to email badalte hi purana link bekaar ho jata hai
        return hash_hmac('sha256', $user->id . '|' . sha1($user->email) . '|' . $expires, config('app.key'));
    }

    /** @return 'verified'|'already'|'expired'|'invalid' */
    public function verify(int $id, int $expires, string $signature): string
    {
        $user = User::find($id);

        if (! $user || ! hash_equals($this->signature($user, $expires), $signature)) {
            return 'invalid';
        }
        if ($expires < now()->timestamp) {
            return 'expired';
        }
        if ($user->email_verified_at) {
            return 'already';
        }

        $user->forceFill(['email_verified_at' => now()])->save();

        $this->safe(fn () => Mail::to($user->email)->send(new WelcomeMail($user)));

        return 'verified';
    }

    // Email fail ho to bhi register ya verify ka kaam na ruke
    private function safe(callable $fn): void
    {
        try {
            $fn();
        } catch (\Throwable $e) {
            report($e);
        }
    }
}