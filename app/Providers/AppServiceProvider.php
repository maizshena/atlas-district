<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

// app/Providers/AppServiceProvider.php named rate limits shared by web and api endpoints
class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('otp-send', fn (Request $request) => Limit::perMinute(3)->by('otp-send:'.strtolower((string) $request->input('email')).'|'.$request->ip()));
        RateLimiter::for('gate-scan', fn (Request $request) => Limit::perMinute(120)->by('gate-scan:'.$this->apiRateLimitKey($request)));
        RateLimiter::for('otp-verify', fn (Request $request) => [
            Limit::perMinute(10)->by('otp-verify-min:'.strtolower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perHour(30)->by('otp-verify-hour:'.strtolower((string) $request->input('email')).'|'.$request->ip()),
        ]);
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(10)->by('login-min:'.strtolower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perHour(60)->by('login-hour:'.$request->ip()),
        ]);
        RateLimiter::for('api-read', fn (Request $request) => Limit::perMinute(120)->by('api-read:'.$this->apiRateLimitKey($request)));
        RateLimiter::for('api-write', fn (Request $request) => Limit::perMinute(30)->by('api-write:'.$this->apiRateLimitKey($request)));
        RateLimiter::for('orders', fn (Request $request) => Limit::perMinute(10)->by('orders:'.$this->apiRateLimitKey($request)));
        RateLimiter::for('payments', fn (Request $request) => Limit::perMinute(10)->by('payments:'.$this->apiRateLimitKey($request)));
    }

    private function apiRateLimitKey(Request $request): string
    {
        return auth()->check() ? (string) $request->user()->getAuthIdentifier() : $request->ip();
    }
}
