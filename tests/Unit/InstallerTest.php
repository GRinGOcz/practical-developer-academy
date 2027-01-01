<?php

declare(strict_types=1);

namespace Pda\Tests\Unit;

use Pda\Installer\Commands;
use Pda\Installer\DesktopShortcut;
use Pda\Installer\Settings;
use Pda\Installer\System;
use Pda\Tests\TemporaryDirectory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

require_once __DIR__ . '/../../installer/common/System.php';
require_once __DIR__ . '/../../installer/common/Commands.php';
require_once __DIR__ . '/../../installer/common/Settings.php';
require_once __DIR__ . '/../../installer/common/DesktopShortcut.php';

final class InstallerTest extends TestCase
{
    use TemporaryDirectory;

    public function testRepeatedSettingIsReadAsDockerComposeReadsIt(): void
    {
        file_put_contents($this->tmp . '/.env', "PDA_PORT=8080\r\nPDA_UID='1'\nPDA_PORT=9000\nPDA_UID='2'\n");
        $settings = new Settings($this->tmp . '/.env');

        self::assertSame(9000, $settings->port());
        self::assertSame('2', $settings->value('PDA_UID'));
    }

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

    public function testEnvFileIsReadableByTheOwnerOnly(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('Windows has no such permission bits.');
        }
        (new Settings($this->tmp . '/.env'))->append('PDA_RUNNER_TOKEN', 'abc');

        self::assertSame(0o600, fileperms($this->tmp . '/.env') & 0o777);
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

    public function testPracticeServerShowsErrorsWhateverPhpIniSays(): void
    {
        mkdir($this->tmp . '/web-001');
        $this->writeFile('.env', "PDA_WORKSPACE_DIR='{$this->tmp}/work'\n");
        mkdir($this->tmp . '/work/web-development/web-001', recursive: true);
        $system = new class ($this->tmp) extends System {
            /** @var list<string> */
            public array $command = [];

            public function passThrough(array $command): int
            {
                $this->command = $command;

                return 0;
            }
        };
        $this->expectOutputRegex('/Server běží/');

        (new Commands($system))->serve('web-001');

        self::assertContains('display_errors=1', $system->command);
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

    /** @return iterable<string, array{string, bool, bool, string, bool}> */
    public static function installations(): iterable
    {
        // folder of the containers, volume exists, this folder has a token, answer, allowed
        yield 'nothing yet' => ['', false, false, '', true];
        yield 'this folder' => ['self', true, false, '', true];
        yield 'another folder' => ['other', true, false, 'PREVZIT', false];
        yield 'another folder, copied .env' => ['other', true, true, '', false];
        yield 'data of an unknown folder' => ['', true, false, '', false];
        yield 'data taken over knowingly' => ['', true, false, 'PREVZIT', true];
        yield 'data of this folder' => ['', true, true, '', true];
    }

    #[DataProvider('installations')]
    public function testASecondCopyDoesNotTakeOverUnnoticed(
        string $containers,
        bool $volume,
        bool $token,
        string $answer,
        bool $allowed,
    ): void {
        mkdir($this->tmp . '/here');
        mkdir($this->tmp . '/other');
        if ($token) {
            $this->writeFile('here/.env', "PDA_RUNNER_TOKEN=abc\n");
        }
        $folder = match ($containers) {
            'self' => $this->tmp . '/here',
            'other' => $this->tmp . '/other',
            default => '',
        };
        $system = new class ($this->tmp . '/here', $folder, $volume, $answer) extends System {
            public function __construct(
                string $root,
                private readonly string $folder,
                private readonly bool $volume,
                private readonly string $answer,
            ) {
                parent::__construct($root);
            }

            public function capture(array $command): array
            {
                return $command[1] === 'ps' ? [0, $this->folder] : [$this->volume ? 0 : 1, ''];
            }

            public function ask(): string
            {
                return $this->answer;
            }
        };
        if (!$allowed) {
            $this->expectException(RuntimeException::class);
        }
        $this->expectOutputRegex('/.*/s');

        (new Commands($system))->requireOwnInstallation();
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
