<?php

namespace Vietiso\Core\HttpClient\Facade;

use Vietiso\Core\Support\Facade;

/**
 * @method static \Vietiso\Core\HttpClient\Response get(string $url, iterable $params = [])
 * @method static \Vietiso\Core\HttpClient\Response post(string $url, iterable $params = [])
 * @method static \Vietiso\Core\HttpClient\Response put(string $url, iterable $params = [])
 * @method static \Vietiso\Core\HttpClient\Response delete(string $url, iterable $params = [])
 * @method static \Vietiso\Core\HttpClient\Response head(string $url, iterable $params = [])
 * @method static \Vietiso\Core\HttpClient\Response patch(string $url, iterable $params = [])
 * @method static \Vietiso\Core\HttpClient\Http timeout(float $timeout)
 * @method static \Vietiso\Core\HttpClient\Http connectTimeout(float $timeout)
 * @method static \Vietiso\Core\HttpClient\Http withBasicAuth(string $username, string $password)
 * @method static \Vietiso\Core\HttpClient\Http withHeader(string $key, string $value)
 * @method static \Vietiso\Core\HttpClient\Http withHeaders(iterable $headers)
 * @method static \Vietiso\Core\HttpClient\Http replaceHeaders(iterable $headers)
 * @method static \Vietiso\Core\HttpClient\Http withToken(string $token)
 * @method static \Vietiso\Core\HttpClient\Http withApiKey(string $key)
 * @method static \Vietiso\Core\HttpClient\Http baseUrl(string $url)
 * @method static \Vietiso\Core\HttpClient\Http v2()
 * @method static \Vietiso\Core\HttpClient\Http attach(string $name, string $path, string $mimeType, string $fileName, int $offset = 0, int $length = 0)
 * @method static \Vietiso\Core\HttpClient\Http accept(string $type)
 * @method static \Vietiso\Core\HttpClient\Http acceptJson()
 * @method static \Vietiso\Core\HttpClient\Http asForm()
 * @method static \Vietiso\Core\HttpClient\Http asJson()
 */
class Http extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'http.client';
    }
}