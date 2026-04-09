<?php

namespace Modules\User\Tests\Feature;

use Vietiso\Core\HttpClient\Facade\Http;

test('can login', function () {
    $res = Http::baseUrl(config('app.url'))
        ->post('/api/user/login', [
            'user_name' => 'pthao-1@vietiso.com',
            'user_password' => '123465',
        ]);

    expect($res->status())->toBe(200);
    expect($res->json())->toHaveKeys([
        'logged_data',
        'access_token',
        'refresh_token'
    ]);

    return $res->json('refresh_token');
});

test('can refresh token', function (string $refreshToken) {
    $res = Http::baseUrl(config('app.url'))
        ->post('/api/user/refresh-token', [
            'refresh_token' => $refreshToken
        ]);

    expect($res->status())->toBe(200);

    expect($res->json())->toHaveKeys([
        'access_token',
        'refresh_token'
    ]);
})->depends('can login');

