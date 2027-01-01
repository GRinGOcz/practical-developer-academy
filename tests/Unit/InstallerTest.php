<?php

declare(strict_types=1);

namespace Pda\Tests\Unit;

use Pda\Installer\Commands;
use Pda\Installer\DesktopShortcut;
use Pda\Installer\Settings;
use Pda\Installer\System;
use Pda\Tests\TemporaryDirectory;
use PHPUnit\Framework\TestCase;
use RuntimeException;

require_once __DIR__ . '/../../installer/common/System.php';
require_once __DIR__ . '/../../installer/common/Commands.php';
require_once __DIR__ . '/../../installer/common/Settings.php';
require_once __DIR__ . '/../../installer/common/DesktopShortcut.php';

final class InstallerTest extends TestCase
{
    use TemporaryDirectory;

    public function testSavingPortKeepsExistingSettings(): void
    {
        $this->writeFile('.env', 'OTHER=1');
        $settings = new Settings($this->tmp . '/.env');
        self::assertNull($settings->port());

        $settings->savePort(8081);

        self::assertSame(8081, $settings->port());
        self::assertSame("OTHER=1\nPDA_PORT=8081\n", file_get_contents($this->tmp . '/.env'));
    }

    public function testPathsWithSpecialCharactersSurviveTheEnvFile(): void
    {
        $settings = new Settings($this->tmp . '/.env');
        $path = '/home/a b/práce #1 $x';

        $settings->append('PDA_WORKSPACE_DIR', $path);

        self::assertSame($path, $settings->value('PDA_WORKSPACE_DIR'));
        self::assertSame("PDA_WORKSPACE_DIR='$path'\n", file_get_contents($this->tmp . '/.env'));
        $this->expectException(RuntimeException::class);
        $settings->append('OTHER', "it's");
    }

    public function testRejectsPrivilegedPort(): void
    {
        $this->writeFile('.env', "PDA_PORT=80\n");

        $this->expectException(RuntimeException::class);
        (new Settings($this->tmp . '/.env'))->port();
    }

    public function testPracticeServerShowsTheNewestCopy(): void
    {
        self::assertNull(Commands::practiceDirectory($this->tmp, 'web-001'));

        mkdir($this->tmp . '/web-001');
        self::assertSame($this->tmp . '/web-001', Commands::practiceDirectory($this->tmp, 'web-001'));

        mkdir($this->tmp . '/web-001-2');
        mkdir($this->tmp . '/web-001-10');
        self::assertSame($this->tmp . '/web-001-10', Commands::practiceDirectory($this->tmp, 'web-001'));
        self::assertSame($this->tmp . '/web-001-2', Commands::practiceDirectory($this->tmp, 'web-001-2'));
        self::assertSame($this->tmp . '/web-001', Commands::practiceDirectory($this->tmp, 'web-001-1'));
    }

    public function testPracticeServerNeverSendsHiddenFiles(): void
    {
        $this->writeFile('site/.env', 'SECRET=1');
        $this->writeFile('site/.git/config', 'private');
        $this->writeFile('site/page.txt', 'public');
        $probe = stream_socket_server('tcp://127.0.0.1:0');
        self::assertNotFalse($probe);
        $address = (string) stream_socket_get_name($probe, false);
        fclose($probe);
        $log = ['file', $this->tmp . '/server.log', 'a'];
        $router = dirname(__DIR__, 2) . '/installer/common/serve-router.php';
        $command = [PHP_BINARY, '-S', $address, '-t', $this->tmp . '/site', $router];
        $server = proc_open($command, [1 => $log, 2 => $log], $pipes);
        self::assertNotFalse($server);
        try {
            $context = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 3]]);
            $get = static fn (string $path): string
                => (string) @file_get_contents("http://$address$path", false, $context);
            for ($i = 0; $i < 100 && $get('/page.txt') !== 'public'; $i++) {
                usleep(50_000);
            }

            self::assertSame('public', $get('/page.txt'));
            foreach (['/.env', '/%2Eenv', '/.git/config'] as $path) {
                self::assertStringContainsString('404', $get($path), $path);
            }
        } finally {
            proc_terminate($server);
            proc_close($server);
        }
    }

    public function testDetectsBusyPort(): void
    {
        $server = stream_socket_server('tcp://127.0.0.1:0');
        self::assertNotFalse($server);
        $port = (int) substr((string) strrchr((string) stream_socket_get_name($server, false), ':'), 1);

        self::assertFalse((new System($this->tmp))->isPortFree($port));
        fclose($server);
    }

    public function testCommandArgumentsAreNotInterpretedByShell(): void
    {
        $argument = 'a b; echo $HOME "žluť"';
        [$code, $output] = (new System($this->tmp))->capture([PHP_BINARY, '-r', 'echo $argv[1];', '--', $argument]);

        self::assertSame(0, $code);
        self::assertSame($argument, $output);
    }

    public function testShortcutQuotesAwkwardPaths(): void
    {
        $contents = DesktopShortcut::contents('/usr/bin/php', '/home/a b/100% $x');

        self::assertStringContainsString('Exec="/usr/bin/php" "/home/a b/100%% \\\\$x/bin/pda" open', $contents);
    }
}
