<?php

declare(strict_types=1);

namespace Pda\Runner;

use RuntimeException;

/** The whole check ends early: cancelled by the student or stopped by a limit. */
final class Interrupted extends RuntimeException
{
    public function __construct(public readonly string $outcome, string $message)
    {
        parent::__construct($message);
    }
}
