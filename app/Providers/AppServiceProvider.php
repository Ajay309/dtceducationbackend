<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use App\Models\Enrollment;
use App\Observers\EnrollmentObserver;
use Illuminate\Auth\Notifications\ResetPassword;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
  public function boot(): void
{
    RateLimiter::for('login', function (Request $request) {
        $email = Str::lower((string) $request->input('email'));

        return [
            Limit::perMinute(5)->by($email . '|' . $request->ip()), // ek email par 5/min
            Limit::perMinute(20)->by($request->ip()),               // ek IP se 20/min
        ];
    });

    Enrollment::observe(EnrollmentObserver::class);

    ResetPassword::createUrlUsing(function ($user, string $token) {
        $base = rtrim(config('lms.frontend_url') ?: config('app.url'), '/');

        return $base.'/reset-password?token='.$token.'&email='.urlencode($user->getEmailForPasswordReset());
    });
}
}
