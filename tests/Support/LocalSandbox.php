<?php

declare(strict_types=1);

namespace Pda\Tests\Support;

use Closure;
use Pda\Runner\Execution;
use Pda\Runner\Sandbox;

/**
 * Runs PHP directly on this computer, so the checking logic can be tested on every system.
 * Only ever for the trusted fixtures of these tests; student code always goes to Docker.
 */
final class LocalSandbox implements Sandbox
{
    public function run(string $sourceDir, array $arguments, Closure $isCancelled): Execution
    {
        if ($isCancelled()) {
            return new Execution(cancelled: true);
        }
        $out = (string) tempnam(sys_get_temp_dir(), 'pda');
        $err = (string) tempnam(sys_get_temp_dir(), 'pda');
        $process = proc_open(
            [
                PHP_BINARY, '-d', 'display_errors=stderr', '-d', 'error_reporting=-1', '-d', 'log_errors=0',
                ...$arguments,
            ],
            [1 => ['file', $out, 'w'], 2 => ['file', $err, 'w']],
            $pipes,
            $sourceDir,
        );
        $exit = $process === false ? 127 : proc_close($process);
        $result = new Execution($exit, (string) file_get_contents($out), (string) file_get_contents($err));
        unlink($out);
        unlink($err);

        return $result;
    }
}
