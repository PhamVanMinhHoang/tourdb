<?php

namespace Vietiso\Core\HttpClient;

use Vietiso\Core\Macro\Macroable;
use Swoole\Coroutine\Http\Client;
use Swoole\Coroutine\Http2\Client as Http2Client;

class Http
{
    use Macroable;

    protected array $headers = [
        'Content-Type' => 'application/json'
    ];

    protected array $query = [];

    protected string $username;

    protected string $password;

    protected array $configs = [
        'timeout' => 30,
        'connect_timeout' => 5,
    ];

    protected float $version = 1.1;

    protected int $maxRetries = 1;

    protected array $files = [];

    protected string $baseUrl = '';

    protected ?RedirectOption $redirectOption = null;

    public function get(string $url, iterable $params = []): Response
    {
        return $this->sendRequest($url, 'GET', $params);
    }

    public function post(string $url, iterable $params = []): Response
    {
        return $this->sendRequest($url, 'POST', $params);
    }

    public function put(string $url, iterable $params = []): Response
    {
        return $this->sendRequest($url, 'PUT', $params);
    }

    public function delete(string $url, iterable $params = []): Response
    {
        return $this->sendRequest($url, 'DELETE', $params);
    }

    public function head(string $url, iterable $params = []): Response
    {
        return $this->sendRequest($url, 'HEAD', $params);
    }

    public function patch(string $url, iterable $params = []): Response
    {
        return $this->sendRequest($url, 'PATCH', $params);
    }

    public function timeout(float $timeout): static
    {
        $this->configs['timeout'] = $timeout;
        return $this;
    }

    public function baseUrl(?string $url = null): static|string
    {
        if (is_null($url)) {
            return $this->baseUrl;
        }
        $this->baseUrl = rtrim(trim($url), '/');
        return $this;
    }

    public function connectTimeout(float $timeout): static
    {
        $this->configs['connect_timeout'] = $timeout;
        return $this;
    }

    public function withBasicAuth(string $username, string $password): static
    {
        $this->username = $username;
        $this->password = $password;
        return $this;
    }

    public function withHeaders(iterable $headers): static
    {
        foreach ($headers as $key => $value) {
            $this->withHeader($key, $value);
        }
        return $this;
    }

    public function withHeader(string $key, string $value): static
    {
        $this->headers[$key] = $value;
        return $this;
    }

    public function withToken(string $token): static
    {
        return $this->withHeader('Authorization', "Bearer $token");
    }

    public function withApiKey(string $key): static
    {
        return $this->withHeader('X-Api-Key', $key);
    }

    public function asJson(): static
    {
        return $this->withHeader('Content-Type', 'application/json');
    }

    public function asForm(): static
    {
        return $this->withHeader('Content-Type', 'application/x-www-form-urlencoded');
    }

    public function accept(string $type): static
    {
        return $this->withHeader('Accept', $type);
    }

    public function acceptJson(): static
    {
        return $this->accept('application/json');
    }

    public function attach(
        string $name,
        string $path,
        string $mimeType,
        string $fileName,
        int $offset = 0,
        int $length = 0
    ): static {
        $this->withHeader('Content-Type', 'multipart/form-data');
        $this->files[$name] = [
            $path,
            $mimeType,
            $fileName,
            $offset,
            $length
        ];
        return $this;
    }

    public function replaceHeaders(iterable $headers): static
    {
        $this->headers = [];
        return $this->withHeaders($headers);
    }

    public function allowRedirect(
        int $max = 5,
        bool $strict = false,
        bool $referer = false,
        array $protocols = ['http', 'https'],
        bool $trackRedirects = false
    ): static {
        $this->redirectOption = new RedirectOption(
            $max,
            $strict,
            $referer,
            $protocols,
            $trackRedirects
        );
        return $this;
    }

    public function onRedirect(callable $handle): static
    {
        if (is_null($this->redirectOption)) {
            $this->allowRedirect();
        }

        $this->redirectOption->onRedirect = $handle;
        return $this;
    }

    public function withParams(array $params): static
    {
        $this->query = array_merge($this->query, $params);
        return $this;
    }

    protected function buildSwooleClient(string $host, int $port, bool $ssl)
    {
        if ($this->version == 2) {
            return new Http2Client($host);
        }

        return new Client($host, $port, $ssl);
    }

    protected function sendRequest(string $url, string $method, iterable $params = []): Response
    {
        $params = iterator_to_list($params);
        if (strpos($url, '?') !== 0) {
            $this->baseUrl = !empty($this->baseUrl)
                ? $this->baseUrl . '/'
                : '';
        }

        $urlInfo = parse_url($this->baseUrl . ltrim(trim($url), '/'));
        $host = $urlInfo['host'] ?? $urlInfo['path'];
        if (
            (empty($urlInfo['host']) && !empty($urlInfo['path']))
            || (!empty($urlInfo['host']) && empty($urlInfo['path']))
        ) {
            $path = '/';
        } else {
            $path = $urlInfo['path'];
        }

        if (in_array($method, ['GET', 'HEAD'])) {
            $query = [];
            if (isset($urlInfo['query'])) {
                parse_str($urlInfo['query'], $query);
            }
            $this->query = array_merge($this->query, $query, $params);
        }

        $port = $urlInfo['port'] ?? ($urlInfo['scheme'] === 'https' ? 443 : 80);
        $ssl = $port === 443;
        $swooleClient = $this->buildSwooleClient($host, $port, $ssl);
        if (!empty($this->headers)) {
            $swooleClient->setHeaders($this->headers);
        }

        if (in_array($method, ['POST', 'PUT', 'DELETE', 'PATCH'])) {
            if (strpos($this->headers['Content-Type'], 'application/json') !== false) {
                $swooleClient->setData(json_encode($params));
            } else {
                $swooleClient->setData($params);
            }
        }

        foreach ($this->files as $name => $file) {
            $swooleClient->addFile(
                $file[0],
                $name,
                $file[1],
                $file[2],
                $file[3],
                $file[4],
            );
        }

        $swooleClient->set($this->configs);
        $swooleClient->setMethod($method);

        if (!empty($this->username)) {
            $swooleClient->setBasicAuth($this->username, $this->password);
        }

        $query = !empty($this->query) ? '?' . http_build_query($this->query) : '';
        $swooleClient->execute($path . $query);
        $swooleClient->close();

        return new Response($swooleClient);
    }
}