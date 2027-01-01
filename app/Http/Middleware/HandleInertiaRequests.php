<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        // Card 7674: a signed-in page is encrypted in the browser's history. Logging out
        // throws the key away (Inertia::clearHistory()).
        if ($request->user() !== null) {
            Inertia::encryptHistory();
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user()?->only('id', 'name', 'email', 'email_verified_at'),
                'isAdmin' => (bool) $request->user()?->isAdmin(),
            ],
        ];
    }
}
