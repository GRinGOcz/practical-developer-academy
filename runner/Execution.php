<?php

declare(strict_types=1);

namespace Pda\Runner;

/** What happened to one run of PHP in the sandbox. */
final readonly class Execution
{
    public function __construct(
        public int $exitCode = 0,
        public string $stdout = '',
        public string $stderr = '',
        public bool $timedOut = false,
        public bool $outputExceeded = false,
        public bool $cancelled = false,
    ) {
    }
}
