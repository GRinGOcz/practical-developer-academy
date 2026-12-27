<?php

declare(strict_types=1);

namespace Pda\Tests\Support;

use Closure;
use Pda\Runner\Execution;
use Pda\Runner\Sandbox;

/** Lets a test decide what the sandbox does, to simulate limits and broken environments. */
final class StubSandbox implements Sandbox
{
    /** @param Closure(list<string>, Closure(): bool): Execution $behaviour */
    public function __construct(private readonly Closure $behaviour)
    {
    }

    public function run(string $sourceDir, array $arguments, Closure $isCancelled): Execution
    {
        // The environment probe succeeds unless the test says the environment is broken.
        if (($arguments[0] ?? '') === '-r') {
            return new Execution(stdout: 'ready');
        }

        return ($this->behaviour)($arguments, $isCancelled);
    }
}
