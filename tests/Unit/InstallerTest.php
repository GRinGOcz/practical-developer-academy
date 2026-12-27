<?php

declare(strict_types=1);

namespace Pda\Tests\Unit;

use Pda\Installer\DesktopShortcut;
use Pda\Installer\Settings;
use Pda\Installer\System;
use Pda\Tests\TemporaryDirectory;
use PHPUnit\Framework\TestCase;
use RuntimeException;

require_once __DIR__ . '/../../installer/common/System.php';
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
