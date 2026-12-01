<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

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
        $this->configurePasswordRules();
        $this->configureRateLimiting();
        $this->configureEmailLinks();
    }

    /**
     * Make the links sent by email open the Vue SPA instead of the API.
     *
     * The verification link is a signed, expiring URL. The signature is relative
     * (path + query only), so it stays valid behind the Vite or production proxy.
     * The SPA path mirrors the API path without the "/api" prefix.
     */
    protected function configureEmailLinks(): void
    {
        ResetPassword::createUrlUsing(function (User $user, string $token): string {
            return config('app.frontend_url').'/reset-password/'.$token.'?'.http_build_query([
                'email' => $user->getEmailForPasswordReset(),
            ]);
        });

        VerifyEmail::createUrlUsing(function (User $user): string {
            $signedApiPath = URL::temporarySignedRoute(
                'verification.verify',
                now()->addMinutes(config('auth.verification.expire', 60)),
                ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())],
                absolute: false,
            );

            return config('app.frontend_url').Str::after($signedApiPath, '/api');
        });
    }

    /**
     * Define the default rules every new password must satisfy.
     *
     * The "uncompromised" check asks the Have I Been Pwned API (only the first
     * 5 characters of the password's SHA-1 hash are sent), so it is skipped
     * while running the test suite to keep tests offline.
     */
    protected function configurePasswordRules(): void
    {
        Password::defaults(function (): Password {
            $rule = Password::min(12)->max(255);

            return $this->app->runningUnitTests() ? $rule : $rule->uncompromised();
        });
    }

    /**
     * Limit how often a single IP address may hit the authentication endpoints.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('auth', function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->ip());
        });
    }
}
