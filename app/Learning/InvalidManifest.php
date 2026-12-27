<?php

declare(strict_types=1);

namespace Pda\Learning;

use RuntimeException;

final class InvalidManifest extends RuntimeException
{
    /** @param list<string> $errors */
    public function __construct(public readonly array $errors)
    {
        parent::__construct("Neplatný manifest kurzu:\n - " . implode("\n - ", $errors));
    }
}
