<?php

// Card 7605: limits on logging in and on setting a new password, one answer for
// every reset that can't go through, and the rule for new passwords.

use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

function tryReset(string $email, string $token = 'not-a-token')
{
    return test()->post('/reset-password', [
        'token' => $token,
        'email' => $email,
        'password' => 'a-new-password-123',
        'password_confirmation' => 'a-new-password-123',
    ]);
}

test('a reset that fails says the same for every address', function () {
    $user = User::factory()->create();
    Password::broker()->createToken($user);
    $answer = __(Password::INVALID_TOKEN);

    foreach ([$user->email, 'nobody@example.com'] as $email) {
        $began = hrtime(true);
        tryReset($email)->assertSessionHasErrors(['email' => $answer]);
        expect((hrtime(true) - $began) / 1e6)->toBeGreaterThan(490);
    }
});

test('new passwords from a reset link are limited per ip', function () {
    config(['auth.account_limits.new_passwords_per_minute' => 2]);

    tryReset('a@example.com');
    tryReset('b@example.com');
    tryReset('c@example.com')
        ->assertSessionHasErrors(['email' => 'Too many attempts. Please try again in 1 minute.']);

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9']);
    tryReset('c@example.com')->assertSessionHasErrors(['email' => __(Password::INVALID_TOKEN)]);
});

test('the reset mail goes out after the answer', function () {
    Notification::fake();
    $user = User::factory()->create();

    app(PasswordResetLinkController::class)->store(Request::create('/forgot-password', 'POST', ['email' => $user->email]));
    Notification::assertNothingSent();

    app(DeferredCallbackCollection::class)->invoke();
    Notification::assertSentTo($user, ResetPassword::class);
});

test('logins are limited per ip, whatever the address', function () {
    config(['auth.account_limits.logins_per_minute' => 3]);
    $user = User::factory()->create();

    foreach (range(1, 3) as $i) {
        $this->post('/login', ['email' => "person{$i}@example.com", 'password' => 'wrong-password']);
    }

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'Too many attempts. Please try again in 1 minute.']);
    $this->assertGuest();

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
        ->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->assertAuthenticatedAs($user);
});

test('wrong passwords for one address are limited over all ips, until a password reset', function () {
    config(['auth.account_limits.wrong_passwords_per_hour' => 3]);
    $user = User::factory()->create();
    $from = fn (int $i) => $this->withServerVariables(['REMOTE_ADDR' => "203.0.113.{$i}"]);

    foreach (range(1, 3) as $i) {
        $from($i)->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);
    }

    $from(4)->post('/login', ['email' => strtoupper($user->email), 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();

    tryReset($user->email, Password::broker()->createToken($user))->assertSessionHasNoErrors();
    $from(5)->post('/login', ['email' => $user->email, 'password' => 'a-new-password-123']);
    $this->assertAuthenticatedAs($user);
});

test('a correct password forgets the wrong ones', function () {
    config(['auth.account_limits.wrong_passwords_per_hour' => 2]);
    $user = User::factory()->create();

    foreach (range(1, 3) as $round) {
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($user);
        auth()->logout();
    }
});

test('a new password needs 10 characters, and an old shorter one still works', function () {
    $user = User::factory()->create(); // 'password': 8 characters

    $this->post('/register', [
        'name' => 'Short', 'email' => 'short@example.com',
        'password' => 'nine-char', 'password_confirmation' => 'nine-char',
    ])->assertSessionHasErrors('password');

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($user);
});

test('a leaked password is refused, and accepted when the check gives no answer', function () {
    config(['auth.leaked_password_check' => true]);
    Notification::fake();
    $suffix = strtoupper(substr(sha1('a-leaked-password'), 5));
    Http::fakeSequence('api.pwnedpasswords.com/*')->push("{$suffix}:12")->push('', 503);
    $register = fn () => $this->post('/register', [
        'name' => 'Leaked', 'email' => 'leaked@example.com',
        'password' => 'a-leaked-password', 'password_confirmation' => 'a-leaked-password',
    ]);

    $register()->assertSessionHasErrors('password');
    $register()->assertSessionHasNoErrors();
    $this->assertAuthenticated();
});
