<?php

use App\Models\User;
use App\Models\UserPage;

test('guests are redirected to login', function () {
    $this->get('/admin')->assertRedirect('/login');
});

test('non-admin users cannot access the admin panel', function () {
    $user = User::factory()->create(['email' => 'someone@example.com']);

    $this->actingAs($user)->get('/admin')->assertForbidden();
});

test('the admin can see all users', function () {
    $admin = User::factory()->create(['email' => 'shay@shaypunter.co.uk', 'google_id' => 'g-admin']);
    User::factory()->count(2)->create();

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Users', false)
            ->has('users.data', 3)
            ->where('users.total', 3)
            ->where('users.lastPage', 1)
            ->where('stats.totalUsers', 3)
        );
});

test('admin email matching is case-insensitive', function () {
    $admin = User::factory()->create(['email' => 'Shay@ShayPunter.co.uk', 'google_id' => 'g-admin']);

    $this->actingAs($admin)->get('/admin')->assertOk();
});

test('a password account with the admin email cannot access the admin panel', function () {
    $user = User::factory()->create(['email' => 'shay@shaypunter.co.uk', 'google_id' => null]);

    $this->actingAs($user)->get('/admin')->assertForbidden();
});

test('an unverified admin email cannot access the admin panel', function () {
    $user = User::factory()->unverified()->create(['email' => 'shay@shaypunter.co.uk', 'google_id' => 'g-admin']);

    $this->actingAs($user)->get('/admin')->assertForbidden();
});

// Card 7618: 50 users a page, and the search runs on the server.
test('the admin gets the users in pages of 50, newest first', function () {
    $admin = User::factory()->create(['email' => 'shay@shaypunter.co.uk', 'google_id' => 'g-admin', 'created_at' => now()->subYear()]);
    User::factory()->count(54)->create();

    $this->actingAs($admin)->get('/admin')->assertInertia(fn ($page) => $page
        ->has('users.data', 50)
        ->where('users.total', 55)
        ->where('users.lastPage', 2)
        ->where('users.previousUrl', null)
        ->where('stats.totalUsers', 55)
    );

    $this->actingAs($admin)->get('/admin?page=2')->assertInertia(fn ($page) => $page
        ->has('users.data', 5)
        ->where('users.data.4.email', 'shay@shaypunter.co.uk')
        ->where('users.nextUrl', null)
    );
});

test('the admin search looks at every user, not only at one page', function (string $search, array $found) {
    $admin = User::factory()->create(['email' => 'shay@shaypunter.co.uk', 'google_id' => 'g-admin', 'name' => 'Admin']);
    $old = User::factory()->create(['name' => 'Zora 100%', 'email' => 'zora_q@example.test', 'created_at' => now()->subYear()]);
    UserPage::factory()->for($old)->create(['slug' => 'zq-grid', 'title' => 'Quiet !savings']);
    User::factory()->count(55)->create(['name' => 'Someone']);

    $this->actingAs($admin)->get('/admin?'.http_build_query(['search' => $search]))->assertInertia(fn ($page) => $page
        ->where('users.data', fn ($users) => $users->pluck('name')->all() === $found)
        ->where('search', trim($search))
        // The numbers at the top stay those of everyone.
        ->where('stats.totalUsers', 57)
    );
})->with([
    'name, any case' => [' zORA ', ['Zora 100%']],
    'email' => ['zora_q@', ['Zora 100%']],
    'page address' => ['zq-grid', ['Zora 100%']],
    'page title' => ['!savings', ['Zora 100%']],
    'a percent sign is just a character' => ['0%', ['Zora 100%']],
    'an underscore is just a character' => ['a_q', ['Zora 100%']],
    'nobody' => ['no such user', []],
]);

test('the page links keep the search', function () {
    $admin = User::factory()->create(['email' => 'shay@shaypunter.co.uk', 'google_id' => 'g-admin', 'name' => 'Admin']);
    User::factory()->count(51)->create(['name' => 'Someone']);

    $this->actingAs($admin)->get('/admin?search=someone')->assertInertia(fn ($page) => $page
        ->where('users.nextUrl', fn ($url) => str_contains($url, 'search=someone') && str_contains($url, 'page=2'))
    );
});

test('a search that is not a text is left out', function () {
    $admin = User::factory()->create(['email' => 'shay@shaypunter.co.uk', 'google_id' => 'g-admin']);

    $this->actingAs($admin)->get('/admin?search[]=x')->assertOk()->assertInertia(fn ($page) => $page
        ->where('search', '')
        ->where('users.total', 1)
    );
});
