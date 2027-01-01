<?php

declare(strict_types=1);

namespace Pda\Tests\Unit;

use Pda\Runner\DockerSandbox;
use Pda\Runner\SandboxFailure;
use Pda\Tests\TemporaryDirectory;
use PHPUnit\Framework\TestCase;

/** A Docker engine that stopped answering must not stop the runner. */
final class DockerSandboxTimeoutTest extends TestCase
{
    use TemporaryDirectory;

    public function testHungClientIsGivenUp(): void
    {
        $sandbox = new DockerSandbox($this->tmp, 'phpunit', 0.2, [PHP_BINARY, '-r', 'sleep(60);', '--'], 0.5);
        $started = microtime(true);

        try {
            $sandbox->run($this->tmp, ['index.php'], static fn (): bool => false);
            self::fail('A hung client must be reported.');
        } catch (SandboxFailure $failure) {
            self::assertStringContainsString('neodpovídá', $failure->getMessage());
        }
        self::assertLessThan(30, microtime(true) - $started);
        self::assertSame([], glob($this->tmp . '/*.{out,err}', GLOB_BRACE));
    }
}
