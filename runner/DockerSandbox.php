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

    /** @param list<string> $docker the Docker client; tests put a stand-in here */
    public function __construct(
        private string $outputDir,
        private string $label,
        private float $timeoutSeconds = 20.0,
        private array $docker = ['docker'],
        private float $clientTimeoutSeconds = 15.0,
    ) {
    }

    /** @return list<string> */
    public function command(string $name, string $sourceDir): array
    {
        return [
            ...$this->docker, 'run', '--rm', '--name', $name, '--label', 'pda.runner=' . $this->label,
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
        try {
            while (($status = proc_get_status($process))['running']) {
                clearstatcache();
                $tooMuch = (int) @filesize($stdout) + (int) @filesize($stderr) > self::MAX_OUTPUT_BYTES;
                $timedOut = microtime(true) > $deadline;
                $cancelled = !$timedOut && !$tooMuch && $isCancelled();
                if ($timedOut || $tooMuch || $cancelled) {
                    $this->remove($name);
                    // The client ends once its container is gone.
                    for ($i = 0; $i < 100 && proc_get_status($process)['running']; $i++) {
                        usleep(100_000);
                    }
                    break;
                }
                usleep(50_000);
            }
            $this->remove($name);

            $result = new Execution(
                $status['exitcode'],
                (string) file_get_contents($stdout, length: self::MAX_OUTPUT_BYTES),
                (string) file_get_contents($stderr, length: self::MAX_OUTPUT_BYTES),
                $timedOut,
                $tooMuch || (int) @filesize($stdout) + (int) @filesize($stderr) > self::MAX_OUTPUT_BYTES,
                $cancelled,
            );
        } finally {
            // A client stuck on a dead engine may ignore the polite signal.
            if (proc_get_status($process)['running']) {
                proc_terminate($process, 9);
            }
            proc_close($process);
            @unlink($stdout);
            @unlink($stderr);
        }

        // 125: the Docker client could not create or start the container.
        if (!$timedOut && !$cancelled && $result->exitCode === 125 && str_contains($result->stderr, 'docker')) {
            throw new SandboxFailure('Docker nespustil testovací kontejner: ' . trim($result->stderr));
        }

        return $result;
    }

    /** Also used after a restart to remove containers an earlier runner left behind. */
    public function removeLeftovers(): void
    {
        $filter = 'label=pda.runner=' . $this->label;
        foreach ($this->docker(['ps', '--all', '--quiet', '--filter', $filter]) ?? [] as $id) {
            $this->remove($id, 'id');
        }
    }

    private function remove(string $container, string $by = 'name'): void
    {
        // A failed removal is written to the runner's log when the container really stayed.
        if (
            $this->docker(['rm', '--force', $container]) === null
            && $this->docker(['ps', '--all', '--quiet', '--filter', "$by=$container"]) !== []
        ) {
            error_log("Testovací kontejner $container se nepodařilo odstranit, zkuste to po restartu runneru.");
        }
    }

    /**
     * A command about containers, given up after a while so that a hung engine cannot stop the runner.
     *
     * @param list<string> $arguments
     * @return ?list<string> output lines; null when the command failed
     * @throws SandboxFailure when Docker did not answer in time
     */
    private function docker(array $arguments): ?array
    {
        $output = tmpfile();
        $errors = tmpfile();
        if ($output === false || $errors === false) {
            return null;
        }
        $process = @proc_open([...$this->docker, ...$arguments], [1 => $output, 2 => $errors], $pipes);
        if ($process === false) {
            return null;
        }
        $deadline = microtime(true) + $this->clientTimeoutSeconds;
        while (($status = proc_get_status($process))['running']) {
            if (microtime(true) > $deadline) {
                proc_terminate($process, 9);
                proc_close($process);
                throw new SandboxFailure('Docker neodpovídá. Restartujte ho a kontrolu spusťte znovu.');
            }
            usleep(20_000);
        }
        proc_close($process);
        if ($status['exitcode'] !== 0) {
            return null;
        }
        rewind($output);

        return array_values(array_filter(explode("\n", trim((string) stream_get_contents($output)))));
    }
}
