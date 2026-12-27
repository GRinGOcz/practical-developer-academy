<?php

declare(strict_types=1);

namespace Pda\Runner;

use Closure;
use RuntimeException;
use Throwable;

/**
 * Runs the runner in the background the same way on every system: a lock file says whether it
 * runs and a stop file asks it to end. No signals, services or shell features are needed.
 */
final readonly class Daemon
{
    private const MAX_LOG_BYTES = 1024 * 1024;

    public function __construct(private string $rootDir)
    {
    }

    /** @phpstan-impure the answer changes while we wait */
    public function isRunning(): bool
    {
        $handle = $this->openLock();
        $free = flock($handle, LOCK_EX | LOCK_NB);
        fclose($handle);

        return !$free;
    }

    public function start(string $script): void
    {
        if ($this->isRunning()) {
            echo "Runner už běží.\n";
            return;
        }
        $log = $this->path('logs/runner.log');
        if (!is_dir(dirname($log))) {
            mkdir(dirname($log), 0o700, true);
        }
        if (is_file($log) && filesize($log) > self::MAX_LOG_BYTES) {
            unlink($log);
        }
        @unlink($this->path('runner.stop'));

        $null = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
        // Deliberately not closed: the runner keeps running after this command ends.
        $process = proc_open(
            [PHP_BINARY, $script, 'run'],
            [['file', $null, 'r'], ['file', $log, 'a'], ['file', $log, 'a']],
            $pipes,
            $this->rootDir,
            null,
            ['create_process_group' => true],
        );
        if ($process === false) {
            throw new RuntimeException('Runner se nepodařilo spustit.');
        }
        for ($i = 0; $i < 50; $i++) {
            usleep(100_000);
            if ($this->isRunning()) {
                echo "Runner spuštěn.\n";
                return;
            }
        }
        throw new RuntimeException('Runner se nespustil. Podívejte se do storage/logs/runner.log.');
    }

    public function stop(): void
    {
        if (!$this->isRunning()) {
            echo "Runner neběží.\n";
            return;
        }
        file_put_contents($this->path('runner.stop'), '');
        // A check in progress is finished first.
        for ($i = 0; $i < 900; $i++) {
            if (!$this->isRunning()) {
                echo "Runner zastaven.\n";
                return;
            }
            usleep(100_000);
        }
        throw new RuntimeException('Runner se nezastavil. Podívejte se do storage/logs/runner.log.');
    }

    /** @param Closure(string, string): (Closure(): bool) $create builds the worker once the lock is held */
    public function serve(Closure $create): void
    {
        $lock = $this->openLock();
        if (!flock($lock, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('Runner už běží.');
        }
        // Detach from the terminal that started us, where the system supports it.
        if (function_exists('posix_setsid')) {
            posix_setsid();
        }
        $temporary = $this->path('runner');
        if (!is_dir($temporary)) {
            mkdir($temporary, 0o700, true);
        }
        $temporary = (string) realpath($temporary);
        $work = $create($temporary, substr(hash('sha256', $this->rootDir), 0, 12));
        $stop = $this->path('runner.stop');
        @unlink($stop);
        $this->log('Runner spuštěn.');

        $lastError = '';
        while (!is_file($stop)) {
            try {
                if (!$work()) {
                    usleep(1_000_000);
                }
                $lastError = '';
            } catch (Throwable $exception) {
                if ($exception->getMessage() !== $lastError) {
                    $lastError = $exception->getMessage();
                    $this->log($lastError);
                }
                usleep(3_000_000);
            }
            clearstatcache();
        }
        @unlink($stop);
        $this->log('Runner zastaven.');
    }

    /** @return resource */
    private function openLock()
    {
        $path = $this->path('runner.lock');
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0o700, true);
        }

        return fopen($path, 'c') ?: throw new RuntimeException('Nelze otevřít zámek runneru.');
    }

    private function path(string $relative): string
    {
        return $this->rootDir . '/storage/' . $relative;
    }

    private function log(string $message): void
    {
        echo '[' . gmdate('c') . '] ', $message, "\n";
    }
}
