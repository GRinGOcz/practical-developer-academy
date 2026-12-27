<?php

declare(strict_types=1);

namespace Pda\Runner;

use Closure;

/**
 * One disposable container per execution. The host watches time and output itself, because
 * nothing inside the container can be trusted to stop.
 */
final readonly class DockerSandbox implements Sandbox
{
    /** PHP 8.4 CLI, multi-arch digest checked 2026-12-27. */
    public const IMAGE = 'php@sha256:d651ca5519da2540f5c7c90488f6e6296a8a768abe6d379a6f53b73d5c413b89';
    public const MAX_OUTPUT_BYTES = 256 * 1024;

    public function __construct(
        private string $outputDir,
        private string $label,
        private float $timeoutSeconds = 20.0,
    ) {
    }

    /** @return list<string> */
    public function command(string $name, string $sourceDir): array
    {
        return [
            'docker', 'run', '--rm', '--name', $name, '--label', 'pda.runner=' . $this->label,
            '--pull', 'never', '--network', 'none', '--read-only', '--cap-drop', 'ALL',
            '--security-opt', 'no-new-privileges', '--user', '65534:65534',
            '--cpus', '1', '--memory', '256m', '--memory-swap', '256m', '--pids-limit', '64',
            '--tmpfs', '/tmp:rw,noexec,nosuid,size=16m', '--log-driver', 'none',
            '--mount', "type=bind,source=$sourceDir,target=/work,readonly", '--workdir', '/work',
            self::IMAGE, 'php',
            '-d', 'display_errors=stderr', '-d', 'error_reporting=-1', '-d', 'log_errors=0',
            '-d', 'max_execution_time=0',
        ];
    }

    public function run(string $sourceDir, array $arguments, Closure $isCancelled): Execution
    {
        // The --mount value is comma separated, so such a path cannot be passed safely.
        if (str_contains($sourceDir, ',')) {
            throw new SandboxFailure('Cesta k aplikaci obsahuje čárku, kterou Docker neumí předat.');
        }
        $name = 'pda_runner_' . bin2hex(random_bytes(8));
        $stdout = $this->outputDir . "/$name.out";
        $stderr = $this->outputDir . "/$name.err";
        $process = @proc_open(
            [...$this->command($name, $sourceDir), ...$arguments],
            [1 => ['file', $stdout, 'w'], 2 => ['file', $stderr, 'w']],
            $pipes,
        );
        if ($process === false) {
            throw new SandboxFailure('Nelze spustit Docker.');
        }

        $deadline = microtime(true) + $this->timeoutSeconds;
        $timedOut = $tooMuch = $cancelled = false;
        while (($status = proc_get_status($process))['running']) {
            clearstatcache();
            $tooMuch = (int) @filesize($stdout) + (int) @filesize($stderr) > self::MAX_OUTPUT_BYTES;
            $timedOut = microtime(true) > $deadline;
            $cancelled = !$timedOut && !$tooMuch && $isCancelled();
            if ($timedOut || $tooMuch || $cancelled) {
                $this->remove($name);
                // The client ends once its container is gone; if Docker hangs, end the client too.
                for ($i = 0; $i < 100 && proc_get_status($process)['running']; $i++) {
                    usleep(100_000);
                }
                proc_terminate($process);
                break;
            }
            usleep(50_000);
        }
        proc_close($process);
        $this->remove($name);

        $result = new Execution(
            $status['exitcode'],
            (string) file_get_contents($stdout, length: self::MAX_OUTPUT_BYTES),
            (string) file_get_contents($stderr, length: self::MAX_OUTPUT_BYTES),
            $timedOut,
            $tooMuch || (int) @filesize($stdout) + (int) @filesize($stderr) > self::MAX_OUTPUT_BYTES,
            $cancelled,
        );
        unlink($stdout);
        unlink($stderr);

        // 125: the Docker client could not create or start the container.
        if (!$timedOut && !$cancelled && $result->exitCode === 125 && str_contains($result->stderr, 'docker')) {
            throw new SandboxFailure('Docker nespustil testovací kontejner: ' . trim($result->stderr));
        }

        return $result;
    }

    /** Also used after a restart to remove containers an earlier runner left behind. */
    public function removeLeftovers(): void
    {
        foreach ($this->docker(['ps', '--all', '--quiet', '--filter', 'label=pda.runner=' . $this->label]) as $id) {
            $this->remove($id);
        }
    }

    private function remove(string $container): void
    {
        $this->docker(['rm', '--force', $container]);
    }

    /**
     * @param list<string> $arguments
     * @return list<string> output lines; empty when the command failed
     */
    private function docker(array $arguments): array
    {
        $output = tmpfile();
        $errors = tmpfile();
        if ($output === false || $errors === false) {
            return [];
        }
        $process = @proc_open(['docker', ...$arguments], [1 => $output, 2 => $errors], $pipes);
        if ($process === false || proc_close($process) !== 0) {
            return [];
        }
        rewind($output);

        return array_values(array_filter(explode("\n", trim((string) stream_get_contents($output)))));
    }
}
