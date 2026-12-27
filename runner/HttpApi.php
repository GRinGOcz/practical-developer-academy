<?php

declare(strict_types=1);

namespace Pda\Runner;

/** Talks to the application on the loopback interface only. */
final readonly class HttpApi implements Api
{
    public function __construct(private int $port, private string $token)
    {
    }

    public function post(string $action, array $data = []): ?array
    {
        $context = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\nX-Pda-Runner-Token: {$this->token}\r\n",
            'content' => json_encode((object) $data, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE),
            'timeout' => 10,
            'ignore_errors' => true,
            'follow_location' => 0,
        ]]);
        $body = @file_get_contents("http://127.0.0.1:{$this->port}/internal/runner/$action", false, $context);
        $headers = http_get_last_response_headers();
        if ($body === false || $headers === null || preg_match('#^HTTP/\S+ (\d{3})#', $headers[0], $match) !== 1) {
            return null;
        }
        $decoded = json_decode($body, true);

        return [(int) $match[1], is_array($decoded) ? $decoded : []];
    }
}
