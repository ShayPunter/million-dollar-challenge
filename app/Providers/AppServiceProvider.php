<?php

namespace App\Providers;

use App\Models\User;
use App\Support\ClientNetwork;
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
        $this->configureSignedInLimits();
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
            ->by('grid|'.ClientNetwork::of($request->ip())));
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
        $tooMany = fn (Request $request, array $headers) => back()
            ->withInput($request->only('name', 'email'))
            ->withErrors(['email' => $this->tooManyMessage($headers)]);

        RateLimiter::for('register', fn (Request $request) => Limit::perHour(
            (int) (config('auth.account_limits.register_per_hour') ?: 5),
        )->by('register|'.ClientNetwork::of($request->ip()))->response($tooMany));

        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinute(
            (int) (config('auth.account_limits.password_resets_per_minute') ?: 6),
        )->by('password-reset|'.ClientNetwork::of($request->ip()))->response($tooMany));

        // Card 7605.
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(
            (int) (config('auth.account_limits.logins_per_minute') ?: 20),
        )->by('login|'.ClientNetwork::of($request->ip()))->response($tooMany));

        RateLimiter::for('new-password', fn (Request $request) => Limit::perMinute(
            (int) (config('auth.account_limits.new_passwords_per_minute') ?: 10),
        )->by('new-password|'.ClientNetwork::of($request->ip()))->response($tooMany));
    }

    /**
     * Card 7609: per account, for the forms that ask for the current password, for
     * changing the email address and for verification mails.
     */
    private function configureSignedInLimits(): void
    {
        // 303, so the browser fetches the page after a PUT, PATCH or DELETE too.
        $tooMany = fn (string $field) => fn (Request $request, array $headers) => back(303)
            ->withErrors([$field => $this->tooManyMessage($headers)]);

        // One count for all of these forms. Each shows the error at its own field.
        RateLimiter::for('account', fn (Request $request) => Limit::perMinute(config('auth.account_limits.account_changes_per_minute'))
            ->by('account|'.$request->user()->id)
            ->response($tooMany(match ($request->route()->getName()) {
                'profile.update' => 'email',
                'password.update' => 'current_password',
                'profile.google.destroy' => 'google_password',
                default => 'password',
            })));

        // Counts only when the address really changed, so a new name or a typo is free.
        RateLimiter::for('email-change', function (Request $request) use ($tooMany) {
            if ($request->input('email') === $request->user()->email) {
                return Limit::none();
            }

            return Limit::perDay(config('auth.account_limits.email_changes_per_day'))
                ->by('email-change|'.$request->user()->id)
                ->after(fn () => $request->user()?->wasChanged('email') ?? false)
                ->response($tooMany('email'));
        });

        RateLimiter::for('verification-mail', function (Request $request) use ($tooMany) {
            $user = $request->user();
            $limits = config('auth.account_limits');

            return array_map(fn (Limit $limit) => $limit->response($tooMany('verification')), [
                Limit::perMinute($limits['verification_mails_per_minute'])->by('verification-mail|minute|'.$user->id),
                Limit::perDay($limits['verification_mails_per_day'])->by('verification-mail|day|'.$user->id),
                // Whichever account it is asked from.
                Limit::perDay($limits['verification_mails_per_address_per_day'])
                    ->by('verification-mail|address|'.strtolower($user->email)),
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $headers  of the answer a limiter would give
     */
    private function tooManyMessage(array $headers): string
    {
        $minutes = max(1, (int) ceil(((int) ($headers['Retry-After'] ?? 60)) / 60));

        return $minutes > 60
            ? trans_choice(
                'Too many attempts. Please try again in :count hour.|Too many attempts. Please try again in :count hours.',
                (int) ceil($minutes / 60),
            )
            : trans_choice(
                'Too many attempts. Please try again in :count minute.|Too many attempts. Please try again in :count minutes.',
                $minutes,
            );
    }
}
