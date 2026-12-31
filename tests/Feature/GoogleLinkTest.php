<?php

// Card 7599: when a linked Google account is removed from an account.

use App\Models\User;
use Illuminate\Support\Facades\Password;

function resetPasswordOf(User $user)
{
    return test()->post('/reset-password', [
        'token' => Password::broker()->createToken($user),
        'email' => $user->email,
        'password' => 'a-new-password-123',
        'password_confirmation' => 'a-new-password-123',
    ])->assertSessionHasNoErrors();
}

test('changing the email address removes the linked Google account', function () {
    $user = User::factory()->create(['google_id' => 'g-1']);

    $this->actingAs($user)->patch('/profile', [
        'name' => $user->name,
        'email' => 'new@example.com',
        'current_password' => 'password',
    ])->assertSessionHasNoErrors();

    expect($user->fresh()->google_id)->toBeNull()
        ->and($user->fresh()->email)->toBe('new@example.com');
});

test('changing only the name keeps the linked Google account', function () {
    $user = User::factory()->create(['google_id' => 'g-1']);

    $this->actingAs($user)->patch('/profile', ['name' => 'New Name', 'email' => $user->email])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->google_id)->toBe('g-1');
});

test('a password reset removes the Google account when the address was never verified', function () {
    $user = User::factory()->unverified()->create(['google_id' => 'g-1']);

    resetPasswordOf($user);

    expect($user->fresh()->google_id)->toBeNull();
});

test('a password reset keeps the Google account of a verified address', function () {
    $user = User::factory()->create(['google_id' => 'g-1']);

    resetPasswordOf($user);

    expect($user->fresh()->google_id)->toBe('g-1');
});

test('the profile shows if a Google account is linked', function (?string $googleId, bool $linked) {
    $this->actingAs(User::factory()->create(['google_id' => $googleId]))
        ->get('/profile')
        ->assertInertia(fn ($page) => $page->component('Profile/Edit')->where('googleLinked', $linked));
})->with(['linked' => ['g-1', true], 'not linked' => [null, false]]);

test('a user can remove the linked Google account with their password', function () {
    $user = User::factory()->create(['google_id' => 'g-1']);

    $this->actingAs($user)->from('/profile')
        ->delete('/profile/google', ['google_password' => 'wrong-password'])
        ->assertSessionHasErrors('google_password');
    expect($user->fresh()->google_id)->toBe('g-1');

    $this->delete('/profile/google', ['google_password' => 'password'])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');
    expect($user->fresh()->google_id)->toBeNull();
});

test('guests cannot remove a Google account', function () {
    $this->delete('/profile/google')->assertRedirect('/login');
});
