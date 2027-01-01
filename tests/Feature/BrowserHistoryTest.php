<?php

use App\Models\User;

// Card 7674: what the browser keeps of a signed-in page, and what such a page holds.

function inertiaPage($response): array
{
    return $response->viewData('page');
}

test('signed-in pages are not stored and are encrypted in the history', function () {
    $user = User::factory()->create();

    foreach (['/dashboard', '/profile', '/'] as $uri) {
        $response = $this->actingAs($user)->get($uri)->assertOk();

        expect($response->headers->get('Cache-Control'))->toContain('no-store')
            ->and(inertiaPage($response)['encryptHistory'] ?? false)->toBeTrue();
    }
});

test('pages for guests stay as they were', function () {
    $response = $this->get('/')->assertOk();

    expect($response->headers->get('Cache-Control'))->not->toContain('no-store')
        ->and(inertiaPage($response)['encryptHistory'] ?? false)->toBeFalse()
        ->and(inertiaPage($response)['clearHistory'] ?? false)->toBeFalse();
});

test('logging out clears the history', function () {
    $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/');

    expect(inertiaPage($this->get('/'))['clearHistory'])->toBeTrue()
        ->and(inertiaPage($this->get('/'))['clearHistory'] ?? false)->toBeFalse();
});

test('deleting the account clears the history', function () {
    $this->actingAs(User::factory()->create())
        ->delete('/profile', ['password' => 'password'])
        ->assertRedirect('/');

    expect(inertiaPage($this->get('/'))['clearHistory'])->toBeTrue();
});

test('a page gets only the account fields it shows', function () {
    $user = User::factory()->create(['google_id' => 'g-123']);

    $this->actingAs($user)->get('/profile')
        ->assertInertia(fn ($page) => $page->where('auth.user', fn ($fields) => $fields->keys()->sort()->values()->all()
            === ['email', 'email_verified_at', 'id', 'name']))
        ->assertDontSee('g-123');

    expect($user->toArray())->not->toHaveKey('google_id');
});

test('logging out and deleting the account load the next page in full', function () {
    $inertia = ['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest'];

    $this->actingAs(User::factory()->create())
        ->post('/logout', [], $inertia)
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', '/');

    $this->actingAs(User::factory()->create())
        ->delete('/profile', ['password' => 'password'], $inertia)
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', '/');
});
