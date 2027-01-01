<?php

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'a-long-password',
        'password_confirmation' => 'a-long-password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

// Card 7676.
test('a sign-up whose email cannot be sent goes on to the page that sends a new one', function () {
    Exceptions::fake();
    Event::listen(Registered::class, fn () => throw new RuntimeException('No mail server'));

    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'a-long-password',
        'password_confirmation' => 'a-long-password',
    ])->assertRedirect('/verify-email')->assertSessionHas('status', 'verification-link-failed');

    $this->assertAuthenticatedAs(User::sole());
    Exceptions::assertReported(RuntimeException::class);

    $this->get('/verify-email')->assertInertia(fn ($page) => $page
        ->component('Auth/VerifyEmail', false)
        ->where('status', 'verification-link-failed')
    );
});
