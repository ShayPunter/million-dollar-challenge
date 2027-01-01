<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Card 7674: the browser keeps no copy of a page made for a signed-in user, so the Back button
 * asks the server again. Inertia's own history is encrypted (HandleInertiaRequests).
 */
class NoStoreForSignedIn
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $signedIn = $request->user() !== null;

        $response = $next($request);

        if ($signedIn || $request->user() !== null) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
