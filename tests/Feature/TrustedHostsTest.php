<?php

// Card 7648: the site answers on its own host names only.

use Illuminate\Http\Request;

beforeEach(function () {
    // The framework skips the check in the testing environment.
    $this->app['env'] = 'production';
});

afterEach(function () {
    Request::setTrustedHosts([]);
});

test('the site answers on its own names', function (string $host) {
    foreach (['/', '/login', '/version', '/up'] as $path) {
        $this->get("https://{$host}{$path}")->assertOk();
    }
})->with(['mymilliondollargrid.com', 'www.mymilliondollargrid.com', 'MyMillionDollarGrid.com', 'mymilliondollargrid.com:443']);

test('the name in APP_URL works too', function () {
    config(['app.url' => 'https://grid.example.test']);

    $this->get('https://grid.example.test/login')->assertOk();
});

test('a wrong or empty APP_URL does not take the site down', function (?string $url) {
    config(['app.url' => $url]);

    $this->get('https://mymilliondollargrid.com/login')->assertOk();
})->with(['http://localhost', 'not a url', '', null]);

test('any other name is refused', function (string $host) {
    foreach (['/', '/forgot-password', '/version'] as $path) {
        $this->get("https://{$host}{$path}")->assertBadRequest();
    }
})->with([
    'evil.example',
    'evil.mymilliondollargrid.com',
    'mymilliondollargrid.com.evil.example',
    'evilmymilliondollargrid.com',
    'mymilliondollargridxcom',
]);
