<?php

use Vietiso\Core\HttpClient\Facade\Http;

it('create tour empty', function () {
    expect(1)->toBe(1);
    dump(config('app.url'));
    Http::baseUrl(config('app.url'))
        ->post('/api/tour');
});
