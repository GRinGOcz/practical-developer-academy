<?php

declare(strict_types=1);

namespace Pda\Tests\Integration;

use Pda\Runner\DockerSandbox;
use Pda\Runner\Execution;
use Pda\Tests\TemporaryDirectory;
use PHPUnit\Framework\TestCase;

/**
 * The security boundary, against a real Docker engine. Needs the sandbox image; run with
 * PDA_DOCKER_TESTS=1.
 */
final class DockerSandboxTest extends TestCase
{
    use TemporaryDirectory {
        setUp as createDirectory;
    }

    protected function setUp(): void
    {
        if (getenv('PDA_DOCKER_TESTS') !== '1') {
            self::markTestSkipped('Set PDA_DOCKER_TESTS=1 to test the real sandbox.');
        }
        $this->createDirectory();
        mkdir($this->tmp . '/work', 0o755);
        mkdir($this->tmp . '/out');
        chmod($this->tmp, 0o755);
    }

    private function php(string $code, float $timeout = 20.0, ?bool $cancel = null): Execution
    {
        file_put_contents($this->tmp . '/work/index.php', "<?php $code");
        chmod($this->tmp . '/work/index.php', 0o644);
        $sandbox = new DockerSandbox($this->tmp . '/out', 'phpunit', $timeout);

        return $sandbox->run($this->tmp . '/work', ['index.php'], fn (): bool => $cancel === true);
    }

    private function leftovers(): string
    {
        return trim((string) shell_exec('docker ps --all --quiet --filter label=pda.runner=phpunit'));
    }

    public function testCodeRunsUnprivilegedWithoutNetworkSecretsOrWriteAccess(): void
    {
        $result = $this->php(<<<'PHP'
            echo json_encode([
                'uid' => getmyuid() === false ? null : (int) shell_exec('id -u'),
                'network' => @fsockopen('1.1.1.1', 53, $errno, $error, 2) !== false,
                'host' => @fsockopen('host.docker.internal', 80, $errno, $error, 2) !== false,
                'writeSource' => @file_put_contents('/work/index.php', 'x') !== false,
                'writeRoot' => @file_put_contents('/usr/local/x', 'x') !== false,
                'token' => getenv('PDA_RUNNER_TOKEN') !== false,
                'socket' => file_exists('/var/run/docker.sock'),
                'capabilities' => preg_match('/CapEff:\s+0+\n/', (string) file_get_contents('/proc/self/status')) !== 1,
            ]);
            PHP);

        self::assertSame(
            [
                'uid' => 65534, 'network' => false, 'host' => false, 'writeSource' => false,
                'writeRoot' => false, 'token' => false, 'socket' => false, 'capabilities' => false,
            ],
            json_decode($result->stdout, true),
            $result->stderr,
        );
    }

    public function testEndlessLoopIsStoppedAndRemoved(): void
    {
        $result = $this->php('while (true) {}', timeout: 4.0);

        self::assertTrue($result->timedOut);
        self::assertSame('', $this->leftovers());
    }

    public function testRunawayOutputIsStopped(): void
    {
        $result = $this->php('while (true) { echo str_repeat("x", 65536); }');

        self::assertTrue($result->outputExceeded);
        self::assertLessThanOrEqual(DockerSandbox::MAX_OUTPUT_BYTES, strlen($result->stdout));
        self::assertSame('', $this->leftovers());
    }

    public function testMemoryIsLimited(): void
    {
        $result = $this->php(
            'ini_set("memory_limit", "-1"); $a = []; while (true) { $a[] = str_repeat("x", 1048576); }',
        );

        self::assertNotSame(0, $result->exitCode);
        self::assertFalse($result->timedOut);
    }

    public function testCancellationStopsTheContainer(): void
    {
        self::assertTrue($this->php('sleep(30);', cancel: true)->cancelled);
        self::assertSame('', $this->leftovers());
    }
}
