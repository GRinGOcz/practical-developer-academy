<?php

declare(strict_types=1);

namespace Pda\Http;

use RuntimeException;

final class HttpError extends RuntimeException
{
    /** @param array<string, string> $headers */
    public function __construct(public readonly int $status, public readonly array $headers = [])
    {
        parent::__construct("HTTP $status");
    }
}
