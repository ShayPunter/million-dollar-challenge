<?php

use App\Http\Middleware\SecurityHeaders;
use App\Models\User;
use Illuminate\Support\Facades\Vite;
use Illuminate\Testing\TestResponse;

// Card 5533: every response carries the security headers, sent by the app
// (Forge's nginx adds only X-Frame-Options and nosniff, and only to 2xx/3xx).

function assertSecurityHeaders(TestResponse $response): void
{
    $response->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    expect($response->headers->get('Content-Security-Policy'))
        ->toMatch("/^base-uri 'self'; object-src 'none'; frame-ancestors 'self'; script-src 'self' 'nonce-[A-Za-z0-9]{40}'; font-src 'self'$/");
    $response->assertHeaderMissing('Content-Security-Policy-Report-Only');
    $response->assertHeader('X-Content-Type-Options', 'nosniff');
    $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    $response->assertHeader('Permissions-Policy', SecurityHeaders::PERMISSIONS_POLICY);

    // nginx sends X-Frame-Options: SAMEORIGIN; a second value from the app would conflict.
    $response->assertHeaderMissing('X-Frame-Options');
}

test('guest responses carry the security headers', function (string $uri, int $status) {
    $response = $this->get($uri);

    $response->assertStatus($status);
    assertSecurityHeaders($response);
})->with([
    'home page' => ['/', 200],
    'login page' => ['/login', 200],
    'unknown page' => ['/no-such-page', 404],
    'unknown grid' => ['/grid/no-such-grid', 404],
    'dashboard redirect' => ['/dashboard', 302],
    'version page (outside the web group)' => ['/version', 200],
    'health check' => ['/up', 200],
]);

test('a signed-in page carries the security headers', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/profile');

    $response->assertOk();
    assertSecurityHeaders($response);
});

// Card 7652.
test('every script of a page carries the nonce of its own response', function () {
    $nonces = [];

    foreach (['/', '/login'] as $uri) {
        $response = $this->get($uri)->assertOk();
        preg_match("/'nonce-([^']+)'/", $response->headers->get('Content-Security-Policy'), $match);
        preg_match_all('/<script\b[^>]*>/', $response->getContent(), $scripts);
        // The page's data is not a script the browser runs.
        $tags = array_filter($scripts[0], fn (string $tag) => ! str_contains($tag, 'application/json'));

        expect(count($tags))->toBeGreaterThan(1);
        foreach ($tags as $tag) {
            expect($tag)->toContain('nonce="'.$match[1].'"');
        }
        $nonces[] = $match[1];
    }

    expect($nonces[0])->not->toBe($nonces[1]);
});

test('the dev server may serve scripts and fonts from its own port', function () {
    $hot = tempnam(sys_get_temp_dir(), 'hot');
    file_put_contents($hot, 'http://localhost:5173');
    Vite::useHotFile($hot);

    try {
        $this->get('/version')->assertHeader('Content-Security-Policy', SecurityHeaders::CONTENT_SECURITY_POLICY);
    } finally {
        unlink($hot);
    }
});

test('a page loads no fonts or styles from elsewhere', function () {
    $this->get('/')->assertOk()->assertDontSee('fonts.bunny.net', false);
});
