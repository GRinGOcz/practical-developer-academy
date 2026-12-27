<?php

declare(strict_types=1);

namespace Pda\Runner;

use Closure;

interface Sandbox
{
    /**
     * Runs PHP with the given arguments over a read-only copy of the source.
     *
     * @param list<string> $arguments
     * @param Closure(): bool $isCancelled
     * @throws SandboxFailure when the environment, not the code, is at fault
     */
    public function run(string $sourceDir, array $arguments, Closure $isCancelled): Execution;
}
