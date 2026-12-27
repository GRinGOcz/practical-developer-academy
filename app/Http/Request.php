<?php

declare(strict_types=1);

namespace Pda\Http;

final readonly class Request
{
    public function __construct(public string $method, public string $path, public string $host)
    {
    }

    /** @param array<mixed> $server */
    public static function fromServer(array $server): self
    {
        $value = static fn (string $key, string $default): string
            => is_string($server[$key] ?? null) ? $server[$key] : $default;

        $path = parse_url($value('REQUEST_URI', '/'), PHP_URL_PATH);

        return new self(
            strtoupper($value('REQUEST_METHOD', 'GET')),
            is_string($path) && $path !== '' ? $path : '/',
            $value('HTTP_HOST', ''),
        );
    }
}
