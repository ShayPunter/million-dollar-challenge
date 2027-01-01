<?php

use App\Support\ClientNetwork;

// Card 8379.
test('an IPv4 address stands for itself and an IPv6 address for its /64 network', function (?string $ip, string $network) {
    expect(ClientNetwork::of($ip))->toBe($network);
})->with([
    ['203.0.113.5', '203.0.113.5'],
    ['::ffff:203.0.113.5', '203.0.113.5'],
    ['2001:db8:1:2::7', '2001:db8:1:2::/64'],
    ['2001:0DB8:1:2:ffff:ffff:ffff:ffff', '2001:db8:1:2::/64'],
    ['2001:db8:1:3::7', '2001:db8:1:3::/64'],
    [null, ''],
    ['nonsense', 'nonsense'],
]);
