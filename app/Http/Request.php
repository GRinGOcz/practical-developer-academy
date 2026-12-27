<?php

declare(strict_types=1);

namespace Pda\Http;

final readonly class Request
{
    /**
     * @param array<mixed> $query
     * @param array<mixed> $post
     */
    public function __construct(
        public string $method,
        public string $path,
        public string $host,
        public array $query = [],
        public array $post = [],
        public ?string $origin = null,
        public string $body = '',
        public ?string $runnerToken = null,
    ) {
    }

    /**
     * @param array<mixed> $server
     * @param array<mixed> $query
     * @param array<mixed> $post
     */
    public static function fromServer(array $server, array $query = [], array $post = [], string $body = ''): self
    {
        $value = static fn (string $key, string $default): string
            => is_string($server[$key] ?? null) ? $server[$key] : $default;

        $path = parse_url($value('REQUEST_URI', '/'), PHP_URL_PATH);

        return new self(
            strtoupper($value('REQUEST_METHOD', 'GET')),
            is_string($path) && $path !== '' ? $path : '/',
            $value('HTTP_HOST', ''),
            $query,
            $post,
            isset($server['HTTP_ORIGIN']) ? $value('HTTP_ORIGIN', '') : null,
            $body,
            isset($server['HTTP_X_PDA_RUNNER_TOKEN']) ? $value('HTTP_X_PDA_RUNNER_TOKEN', '') : null,
        );
    }
}
