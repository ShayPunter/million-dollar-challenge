<?php

/*
|--------------------------------------------------------------------------
| What one account can add (card 7614)
|--------------------------------------------------------------------------
|
| Far above normal use. An account already over a maximum keeps everything
| it has, and can edit and delete it; it just can't add more.
|
*/

return [
    'projects_per_user' => (int) (env('LIMIT_PROJECTS_PER_USER') ?: 200),
    'revenues_per_user' => (int) (env('LIMIT_REVENUES_PER_USER') ?: 10000),

    // Projects listed on the public grid. The totals count all of them.
    'projects_on_grid' => (int) (env('LIMIT_PROJECTS_ON_GRID') ?: 500),

    // Requests: changes per signed-in user, public grid views per IP address.
    'changes_per_minute' => (int) (env('LIMIT_CHANGES_PER_MINUTE') ?: 60),
    'grid_views_per_minute' => (int) (env('LIMIT_GRID_VIEWS_PER_MINUTE') ?: 120),
];
