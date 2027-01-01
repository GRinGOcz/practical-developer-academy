<?php

declare(strict_types=1);

namespace Pda\Installer;

/**
 * Host commands. Arguments are always passed as a list, so no shell ever interprets them.
 * Installer classes deliberately need no Composer autoloader: the host has no vendor directory.
 */
class System
{
    public function __construct(public readonly string $rootDir)
    {
    }

    /**
     * @param list<string> $command
     * @return array{int, string} exit code and combined output
     */
    public function capture(array $command): array
    {
        $output = tmpfile();
        if ($output === false) {
            return [1, ''];
        }
        $process = @proc_open($command, [1 => $output, 2 => $output], $pipes, $this->rootDir);
        if ($process === false) {
            fclose($output);
            return [127, ''];
        }
        $code = proc_close($process);
        rewind($output);
        $text = (string) stream_get_contents($output);
        fclose($output);

        return [$code, trim($text)];
    }

    /**
     * Runs a command with a file as its input and returns its exit code and output.
     *
     * @param list<string> $command
     * @return array{int, string}
     */
    public function feed(array $command, string $file): array
    {
        $output = tmpfile();
        if ($output === false) {
            return [1, ''];
        }
        $pipes = [0 => ['file', $file, 'r'], 1 => $output, 2 => $output];
        $process = @proc_open($command, $pipes, $opened, $this->rootDir);
        if ($process === false) {
            fclose($output);
            return [127, ''];
        }
        $code = proc_close($process);
        rewind($output);
        $text = (string) stream_get_contents($output);
        fclose($output);

        return [$code, trim($text)];
    }

    /**
     * Runs a command whose progress the user should see.
     *
     * @param list<string> $command
     */
    public function passThrough(array $command): int
    {
        $process = @proc_open($command, [STDIN, STDOUT, STDERR], $pipes, $this->rootDir);

        return $process === false ? 127 : proc_close($process);
    }

    /** One line typed by the user; empty when nobody can answer. */
    public function ask(): string
    {
        return trim((string) fgets(STDIN));
    }

    public function isPortFree(int $port): bool
    {
        $client = @fsockopen('127.0.0.1', $port, $errorCode, $errorMessage, 0.5);
        if ($client !== false) {
            fclose($client);
            return false;
        }
        $server = @stream_socket_server("tcp://127.0.0.1:$port");
        if ($server === false) {
            return false;
        }
        fclose($server);

        return true;
    }

    public function isHealthy(int $port): bool
    {
        $context = stream_context_create(['http' => ['timeout' => 3]]);

        return @file_get_contents("http://127.0.0.1:$port/health", false, $context) === "ok\n";
    }
}
