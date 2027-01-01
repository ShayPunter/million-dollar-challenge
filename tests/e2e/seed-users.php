<?php

// Creates the admin account and a list of users in the E2E database (see env.js).
// Usage: php tests/e2e/seed-users.php 60 a-password

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Str;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[$count, $password] = [(int) $argv[1], $argv[2]];

// smoke.spec.js registers this address itself, so a spec that uses this file runs after it (by
// name), and finds that account here.
$admin = User::firstOrNew(['email' => config('app.admin_emails')[0]]);
$admin->forceFill([
    'name' => 'E2E Admin',
    'google_id' => 'e2e-admin',
    'email_verified_at' => now(),
    'password' => $password,
])->save();

for ($i = 1; $i <= $count; $i++) {
    User::updateOrCreate(
        ['email' => "listed-{$i}@example.test"],
        ['name' => "Listed User {$i}", 'password' => Str::random(32)],
    )->forceFill(['created_at' => now()->subYear()->subMinutes($i)])->save();
}

echo $admin->email;
