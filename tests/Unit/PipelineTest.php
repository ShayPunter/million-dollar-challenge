<?php

// Card 7629: what CI runs and with which rights, and how old a new package must be.

use Symfony\Component\Yaml\Yaml;

test('every action is pinned to a commit and the token can only read', function () {
    $path = __DIR__.'/../../.github/workflows/ci.yml';
    $workflow = Yaml::parseFile($path);

    preg_match_all('/^\s*(?:- )?uses:\s*(.+)$/m', file_get_contents($path), $uses);
    expect($uses[1])->not->toBeEmpty()->each->toMatch('/^[\w.\/-]+@[0-9a-f]{40} # v\d+\.\d+\.\d+$/');

    expect($workflow['permissions'])->toBe(['contents' => 'read']);

    $checkouts = array_filter(
        $workflow['jobs']['test']['steps'],
        fn (array $step) => str_starts_with($step['uses'] ?? '', 'actions/checkout@'),
    );
    expect($checkouts)->not->toBeEmpty()
        ->each(fn ($step) => $step->with->toMatchArray(['persist-credentials' => false]));
});

test('a new package version waits 7 days', function () {
    $root = __DIR__.'/../../';

    expect(Yaml::parseFile($root.'.github/dependabot.yml')['updates'])
        ->each(fn ($update) => $update->cooldown->toBe(['default-days' => 7]));
    expect(file_get_contents($root.'.npmrc'))->toContain('min-release-age=7');
    expect(json_decode(file_get_contents($root.'composer.json'), true)['config']['policy']['cooldown']['period'])
        ->toBe('7 days');
});
