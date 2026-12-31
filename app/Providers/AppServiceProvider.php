<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\NotPwnedVerifier;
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
        Vite::prefetch(concurrency: 3);

        Gate::define('viewAdmin', fn (User $user) => $user->isAdmin());

        $this->configureAccountLimits();
        $this->configurePasswordRule();
        $this->configureUsageLimits();
    }

    /**
     * Card 7614: changes per user, and views of the public grid per IP address.
     */
    private function configureUsageLimits(): void
    {
        $message = 'That was a lot of changes at once. Please wait a minute and try again.';

        // 303, so the browser fetches the page after a PUT or DELETE too. Each form
        // on the dashboard shows the error of its own field.
        RateLimiter::for('changes', fn (Request $request) => Limit::perMinute(config('limits.changes_per_minute'))
            ->by('changes|'.$request->user()->id)
            ->response(fn () => back(303)->withErrors(
                array_fill_keys(['name', 'amount', 'slug', 'title'], $message),
            )));

        RateLimiter::for('grid', fn (Request $request) => Limit::perMinute(config('limits.grid_views_per_minute'))
            ->by('grid|'.$request->ip()));
    }

    /**
     * Card 7605: for a password being set, never for one being used to log in.
     * The leak check sends the first five characters of the password's hash to
     * Have I Been Pwned. Without an answer the password is accepted.
     */
    private function configurePasswordRule(): void
    {
        Password::defaults(fn () => config('auth.leaked_password_check')
            ? Password::min(10)->uncompromised()
            : Password::min(10));

        // The framework waits up to 30 seconds for that answer.
        $this->app->extend(
            UncompromisedVerifier::class,
            fn ($verifier, $app) => new NotPwnedVerifier($app->make(HttpFactory::class), 3),
        );
    }

    /**
     * Card 5532: sign-ups and "forgot password" requests per IP address.
     * Going over shows the form's email error instead of a bare 429 page.
     */
    private function configureAccountLimits(): void
    {
        $tooMany = function (Request $request, array $headers) {
            $minutes = max(1, (int) ceil(((int) ($headers['Retry-After'] ?? 60)) / 60));

            return back()
                ->withInput($request->only('name', 'email'))
                ->withErrors([
                    'email' => trans_choice(
                        'Too many attempts. Please try again in :count minute.|Too many attempts. Please try again in :count minutes.',
                        $minutes,
                    ),
                ]);
        };

        RateLimiter::for('register', fn (Request $request) => Limit::perHour(
            (int) (config('auth.account_limits.register_per_hour') ?: 5),
        )->by('register|'.$request->ip())->response($tooMany));

        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinute(
            (int) (config('auth.account_limits.password_resets_per_minute') ?: 6),
        )->by('password-reset|'.$request->ip())->response($tooMany));

        // Card 7605.
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(
            (int) (config('auth.account_limits.logins_per_minute') ?: 20),
        )->by('login|'.$request->ip())->response($tooMany));

        RateLimiter::for('new-password', fn (Request $request) => Limit::perMinute(
            (int) (config('auth.account_limits.new_passwords_per_minute') ?: 10),
        )->by('new-password|'.$request->ip())->response($tooMany));
    }
}
