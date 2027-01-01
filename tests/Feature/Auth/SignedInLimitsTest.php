<?php

// Card 7609: limits per account on the forms that ask for the current password, on
// new email addresses and on verification mails.

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

const WAIT_A_MINUTE = 'Too many attempts. Please try again in 1 minute.';

/** Move the account to another address, the way the profile form does. */
function moveTo(User $user, string $email, string $password = 'password')
{
    return test()->actingAs($user->fresh())
        ->patch('/profile', ['name' => $user->name, 'email' => $email, 'current_password' => $password]);
}

test('every form that asks for the current password stops after six tries', function (string $method, string $uri, array $data, string $field) {
    $user = User::factory()->create(['google_id' => 'google-1']);
    $this->actingAs($user);

    foreach (range(1, 6) as $i) {
        $this->from('/profile')->{$method}($uri, $data)->assertInvalid([$field => 'incorrect']);
    }

    // The right password doesn't help any more either.
    $right = array_map(fn ($value) => $value === 'wrong-password' ? 'password' : $value, $data);
    $this->from('/profile')->{$method}($uri, $right)
        ->assertStatus(303)
        ->assertRedirect('/profile')
        ->assertInvalid([$field => WAIT_A_MINUTE]);

    $fresh = $user->fresh();
    expect($fresh->google_id)->toBe('google-1')->and($fresh->email)->toBe($user->email);

    $this->travel(61)->seconds();
    $this->from('/profile')->{$method}($uri, $right)->assertSessionHasNoErrors();
})->with([
    'change the password' => ['put', '/password', ['current_password' => 'wrong-password', 'password' => 'a-new-password-123', 'password_confirmation' => 'a-new-password-123'], 'current_password'],
    'delete the account' => ['delete', '/profile', ['password' => 'wrong-password'], 'password'],
    'remove the google account' => ['delete', '/profile/google', ['google_password' => 'wrong-password'], 'google_password'],
    'confirm the password' => ['post', '/confirm-password', ['password' => 'wrong-password'], 'password'],
]);

test('a new email address stops after six tries of the password', function () {
    $user = User::factory()->create();

    foreach (range(1, 6) as $i) {
        moveTo($user, 'new@example.com', 'wrong-password')->assertInvalid(['current_password' => 'incorrect']);
    }

    moveTo($user, 'new@example.com')->assertInvalid(['email' => WAIT_A_MINUTE]);
    expect($user->fresh()->email)->toBe($user->email);
});

test('the forms share one count, and another account has its own', function () {
    $user = User::factory()->create();

    foreach (range(1, 3) as $i) {
        $this->actingAs($user)->post('/confirm-password', ['password' => 'wrong-password']);
        $this->actingAs($user)->delete('/profile', ['password' => 'wrong-password']);
    }

    $this->actingAs($user)->delete('/profile', ['password' => 'password'])->assertInvalid(['password' => WAIT_A_MINUTE]);
    expect($user->fresh())->not->toBeNull();

    $this->actingAs(User::factory()->create())->post('/confirm-password', ['password' => 'password'])->assertSessionHasNoErrors();
});

test('five new email addresses a day, and only real changes count', function () {
    config(['auth.account_limits.account_changes_per_minute' => 100]);
    $user = User::factory()->create();
    $taken = User::factory()->create();

    // A new name, a refused password and a taken address are free.
    foreach (range(1, 6) as $i) {
        moveTo($user, $user->email)->assertSessionHasNoErrors();
        moveTo($user, 'new@example.com', 'wrong-password')->assertInvalid('current_password');
        moveTo($user, $taken->email)->assertInvalid('email');
    }

    foreach (range(1, 5) as $i) {
        moveTo($user, "new{$i}@example.com")->assertSessionHasNoErrors();
    }

    moveTo($user, 'new6@example.com')->assertInvalid(['email' => 'Too many attempts. Please try again in 24 hours.']);
    expect($user->fresh()->email)->toBe('new5@example.com');

    // The name can still change.
    $this->actingAs($user->fresh())->patch('/profile', ['name' => 'Renamed', 'email' => 'new5@example.com'])->assertSessionHasNoErrors();
    expect($user->fresh()->name)->toBe('Renamed');

    $this->travel(25)->hours();
    moveTo($user, 'new6@example.com')->assertSessionHasNoErrors();
});

test('verification mails are limited per account, also over several addresses', function () {
    Notification::fake();
    config(['auth.account_limits.verification_mails_per_day' => 4]);
    $user = User::factory()->unverified()->create();
    $send = fn () => $this->actingAs($user->fresh())->from('/verify-email')->post('/email/verification-notification');

    $send()->assertSessionHas('status', 'verification-link-sent');
    $send();
    moveTo($user, 'second@example.com')->assertSessionHasNoErrors();
    $send();
    $send()->assertSessionHasNoErrors();

    $send()->assertRedirect('/verify-email')->assertInvalid(['verification' => 'Too many attempts. Please try again in 24 hours.']);
    Notification::assertSentTimes(VerifyEmail::class, 4);
});

test('verification mails are limited per address, whichever account asks', function () {
    Notification::fake();
    config(['auth.account_limits.verification_mails_per_address_per_day' => 2]);
    $send = fn (User $user) => $this->actingAs($user->fresh())->post('/email/verification-notification');

    $first = User::factory()->unverified()->create(['email' => 'target@example.com']);
    $send($first)->assertSessionHasNoErrors();
    $send($first)->assertSessionHasNoErrors();
    moveTo($first, 'elsewhere@example.com')->assertSessionHasNoErrors();

    $second = User::factory()->unverified()->create(['email' => 'target@example.com']);
    $send($second)->assertInvalid('verification');
    $send($first)->assertSessionHasNoErrors();
    Notification::assertSentTimes(VerifyEmail::class, 3);
});
