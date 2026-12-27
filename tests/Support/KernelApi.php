<?php

declare(strict_types=1);

namespace Pda\Tests\Support;

use Pda\Http\Kernel;
use Pda\Http\Request;
use Pda\Runner\Api;

/** The runner's view of the application, without a network in between. */
final class KernelApi implements Api
{
    public function __construct(private ?Kernel $kernel, private readonly string $token)
    {
    }

    public function post(string $action, array $data = []): ?array
    {
        $response = $this->kernel?->handle(new Request(
            'POST',
            "/internal/runner/$action",
            '127.0.0.1:8080',
            body: json_encode((object) $data, JSON_THROW_ON_ERROR),
            runnerToken: $this->token,
        ));
        if ($response === null) {
            return null;
        }
        $body = json_decode($response->body, true);

        return [$response->status, is_array($body) ? $body : []];
    }
}
