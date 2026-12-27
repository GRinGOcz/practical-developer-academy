<?php

declare(strict_types=1);

namespace Pda\Runner;

interface Api
{
    /**
     * @param array<string, mixed> $data
     * @return array{int, array<mixed>}|null status and body; null when the application is unreachable
     */
    public function post(string $action, array $data = []): ?array;
}
