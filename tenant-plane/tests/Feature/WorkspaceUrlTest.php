<?php

use App\Models\Workspace;

it('builds urls on the workspace subdomain, keeping the scheme and port', function (string $appUrl, string $expected) {
    config(['app.url' => $appUrl]);

    $workspace = new Workspace(['subdomain' => 'akos60']);

    expect($workspace->url('/invitations/abc'))->toBe($expected);
})->with([
    'production' => ['https://inboxpanda.site', 'https://akos60.inboxpanda.site/invitations/abc'],
    'local' => ['http://localhost:8002', 'http://akos60.localhost:8002/invitations/abc'],
]);
