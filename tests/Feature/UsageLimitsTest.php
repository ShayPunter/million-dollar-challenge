<?php

// Card 7614: how much one account can add, how fast, and what it can send.

use App\Models\Project;
use App\Models\Revenue;
use App\Models\User;
use App\Models\UserPage;

test('no more projects than the maximum, and existing ones stay editable', function () {
    config(['limits.projects_per_user' => 2]);
    $user = User::factory()->create();
    // Already over it, from before there was a maximum.
    $projects = Project::factory()->count(3)->for($user)->create();
    Project::factory()->count(3)->create();

    $this->actingAs($user)->post('/projects', ['name' => 'One more'])->assertSessionHasErrors('name');
    expect($user->projects()->count())->toBe(3);

    $this->put("/projects/{$projects[0]->id}", ['name' => 'Renamed'])->assertSessionHasNoErrors();
    expect($projects[0]->fresh()->name)->toBe('Renamed');

    $this->delete("/projects/{$projects[0]->id}");
    $this->delete("/projects/{$projects[1]->id}");
    $this->post('/projects', ['name' => 'Room again'])->assertSessionHasNoErrors();
    expect($user->projects()->count())->toBe(2);
});

test('no more income entries than the maximum, and existing ones stay editable', function () {
    config(['limits.revenues_per_user' => 2]);
    $project = Project::factory()->create();
    $entries = Revenue::factory()->count(3)->for($project)->create(['user_id' => $project->user_id]);

    $this->actingAs($project->user)
        ->post('/revenues', ['project_id' => $project->id, 'amount' => 5])
        ->assertSessionHasErrors('amount');
    expect(Revenue::count())->toBe(3);

    $this->put("/revenues/{$entries[0]->id}", ['amount' => 7])->assertSessionHasNoErrors();
    expect((float) $entries[0]->fresh()->amount)->toBe(7.0);
    $this->get('/dashboard')->assertInertia(fn ($page) => $page->has('projects.0.revenues', 3));
});

test('changes are limited per user', function () {
    config(['limits.changes_per_minute' => 2]);
    [$user, $other] = User::factory()->count(2)->create();
    $project = Project::factory()->for($user)->create(['name' => 'Kept']);

    $this->actingAs($user)->post('/projects', ['name' => 'One']);
    $this->post('/projects', ['name' => 'Two']);
    $this->from('/dashboard')->post('/projects', ['name' => 'Three'])
        ->assertRedirect('/dashboard')
        ->assertSessionHasErrors('name');
    $this->from('/dashboard')->delete("/projects/{$project->id}")->assertStatus(303)->assertRedirect('/dashboard');
    expect($user->projects()->pluck('name')->all())->toBe(['Kept', 'One', 'Two']);

    $this->actingAs($other)->post('/projects', ['name' => 'Mine'])->assertSessionHasNoErrors();
});

test('the public grid is limited per ip', function () {
    config(['limits.grid_views_per_minute' => 2]);
    UserPage::factory()->create(['slug' => 'busy']);

    $this->get('/grid/busy')->assertOk();
    $this->get('/grid/busy')->assertOk();
    $this->get('/grid/busy')->assertTooManyRequests();
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->get('/grid/busy')->assertOk();
});

test('the public grid lists a limited number of projects and counts them all', function () {
    config(['limits.projects_on_grid' => 2]);
    $owner = UserPage::factory()->create(['slug' => 'long'])->user;
    foreach (['A', 'B', 'C'] as $name) {
        $project = Project::factory()->for($owner)->create(['name' => $name]);
        Revenue::factory()->for($project)->create(['user_id' => $owner->id, 'amount' => 1000]);
    }

    $this->get('/grid/long')->assertInertia(fn ($page) => $page
        ->has('stats.projects', 2)
        ->where('stats.projects.0.name', 'A')
        ->where('stats.total_revenue', fn ($total) => (float) $total === 3000.0)
    );
});

test('text fields must be text', function (string $url, array $input, string $field) {
    $project = Project::factory()->create();

    $this->actingAs($project->user)
        ->post($url, [...$input, $field => ['not', 'text']])
        ->assertSessionHasErrors($field);
})->with([
    'project name' => ['/projects', [], 'name'],
    'page address' => ['/user-page', ['title' => 'T', 'description' => 'D'], 'slug'],
    'page title' => ['/user-page', ['slug' => 'my-grid', 'description' => 'D'], 'title'],
    'page description' => ['/user-page', ['slug' => 'my-grid', 'title' => 'T'], 'description'],
    'project of an entry' => ['/revenues', ['amount' => 5], 'project_id'],
]);

test('creating allows the same lengths as editing', function () {
    $user = User::factory()->create();
    $long = str_repeat('a', 255);

    $this->actingAs($user)->post('/projects', ['name' => $long])->assertSessionHasNoErrors();
    $this->post('/user-page', ['slug' => 'my-grid', 'title' => $long, 'description' => 'D'])->assertSessionHasNoErrors();
    $this->actingAs($user->fresh())
        ->put('/user-page', ['title' => $long, 'description' => 'D'])
        ->assertRedirect()->assertSessionHasNoErrors();
    $this->put('/user-page', ['title' => $long.'a', 'description' => 'D'])->assertSessionHasErrors('title');
});
