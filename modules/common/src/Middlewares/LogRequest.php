<?php

namespace Vietiso\Modules\Common\Middlewares;

use Closure;
use Vietiso\Core\Database\ConnectionManagerInterface;
use Vietiso\Core\Http\File\UploadedFile;
use Vietiso\Core\Http\Request;

class LogRequest
{
    public function __construct(protected ConnectionManagerInterface $connectionManager) {}

    public function handle(Request $request, Closure $next)
    {
        $startTime = date('Y-m-d H:i:s');
        $start = microtime(true);
        $response = $next($request);
        $end = microtime(true);
        $connection = $this->connectionManager->getConnection();
        $connection
            ->query()
            ->table('log_requests')
            ->insert([
                'url' => $request->fullUrl(),
                'execution_time' => $end - $start,
                'start_time' => $startTime,
                'ip' => $request->ip(),
                'curl' => $this->buildCurlCommand($request),
            ]);

        return $response;
    }

    public function buildCurlCommand(Request $request): string
    {
        $body = $request->all();
        foreach ($body as $key => $value) {
            if ($value instanceof UploadedFile) {
                $body[$key] = null;
            }
        }

        $headers = $request->headers->all();
        $method = strtoupper($request->method());
        $url = $request->fullUrl();
        unset($headers['content-length']);

        $curl = ["curl"];

        // Method
        if ($method !== 'GET') {
            $curl[] = "-X $method";
        }

        // Headers
        foreach ($headers as $key => $value) {
            if (is_array($value)) {
                $value = join(', ', $value);
            }
            // loại bỏ quote dư thừa xung quanh header value
            $value = trim($value, '"');
            $curl[] = "-H " . escapeshellarg("$key: $value");
        }

        // Body
        if ($body !== null) {
            $contentType = $headers['content-type'][0] ?? $headers['Content-Type'][0] ?? '';

            if (is_array($body)) {
                if (str_contains($contentType, 'application/json')) {
                    $body = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                } elseif (str_contains($contentType, 'application/x-www-form-urlencoded')) {
                    $body = http_build_query($body);
                } else {
                    // fallback dùng query string
                    $body = http_build_query($body);
                }
            }
            $curl[] = "-d " . escapeshellarg($body);
        }

        // URL cuối cùng
        $curl[] = escapeshellarg($url);

        return implode(' ', $curl);
    }
}
