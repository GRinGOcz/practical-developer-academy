<?php

declare(strict_types=1);

namespace Pda\Installer;

use Pda\Runner\DockerSandbox;
use Pda\Runner\SandboxFailure;

/**
 * @phpstan-type Check array{name: string, ok: bool, detail: string}
 */
final readonly class Diagnostics
{
    private const MIN_FREE_BYTES = 2 * 1024 ** 3;

    public function __construct(private System $system)
    {
    }

    /**
     * Conditions without which nothing can be installed or started.
     *
     * @return list<Check>
     */
    public function prerequisites(): array
    {
        $required = ['dom', 'json', 'mbstring', 'tokenizer'];
        $missing = array_filter($required, fn (string $extension): bool => !extension_loaded($extension));
        $checks = [$this->check(
            'PHP na tomto počítači',
            version_compare((string) phpversion(), '8.4.1', '>=') && $missing === [],
            PHP_VERSION . ' (' . php_uname('s') . ' ' . php_uname('m') . ')',
            'Je potřeba PHP 8.4.1 nebo novější s rozšířeními dom, json, mbstring a tokenizer.'
                . ($missing === [] ? '' : ' Chybí: ' . implode(', ', $missing) . '.'),
        )];

        [$code, $version] = $this->system->capture(['docker', '--version']);
        $checks[] = $this->check(
            'Docker',
            $code === 0,
            $version,
            'Nainstalujte Docker Desktop (Windows, macOS) nebo Docker Engine (Linux): '
                . 'https://docs.docker.com/get-docker/',
        );
        if ($code !== 0) {
            return $checks;
        }

        [$code, $version] = $this->system->capture(['docker', 'compose', 'version']);
        $checks[] = $this->check('Docker Compose', $code === 0, $version, 'Doinstalujte plugin Docker Compose v2.');

        [$code, $type] = $this->system->capture(['docker', 'info', '--format', '{{.OSType}}']);
        $checks[] = $this->check(
            'Běžící engine pro linuxové kontejnery',
            $code === 0 && $type === 'linux',
            'linux',
            'Spusťte Docker a ověřte, že používá linuxové kontejnery a váš účet k němu má přístup.',
        );

        $free = @disk_free_space($this->system->rootDir);
        $checks[] = $this->check(
            'Volné místo na disku s aplikací',
            $free === false || $free >= self::MIN_FREE_BYTES,
            $free === false ? 'nelze zjistit' : sprintf('%.1f GB', $free / 1024 ** 3),
            'Uvolněte alespoň 2 GB.',
        );

        return $checks;
    }

    /**
     * Full report including the state of the installed application.
     *
     * @return list<Check>
     */
    public function report(): array
    {
        $checks = $this->prerequisites();
        if (in_array(false, array_column($checks, 'ok'), true)) {
            return $checks;
        }

        [$code] = $this->system->capture(['docker', 'image', 'inspect', 'pda/app:local', '--format', '{{.Id}}']);
        $checks[] = $this->check('Image aplikace', $code === 0, 'připraven', 'Spusťte instalaci.');

        $port = (new Settings($this->system->rootDir . '/.env'))->port() ?? Settings::DEFAULT_PORT;
        $healthy = $this->system->isHealthy($port);
        $checks[] = $this->check(
            'Aplikace odpovídá',
            $healthy,
            "http://127.0.0.1:$port",
            $this->system->isPortFree($port)
                ? 'Aplikace neběží. Spusťte: ./pda start (Windows: .\pda start)'
                : "Port $port používá jiný program, nebo aplikace neodpovídá. Log: docker compose logs app",
        );

        if ($healthy) {
            [$code] = $this->system->capture(['docker', 'compose', 'exec', '-T', 'app', 'test', '-w', '/workspace']);
            $checks[] = $this->check(
                'Aplikace může zapisovat do pracovní složky',
                $code === 0,
                (new Settings($this->system->rootDir . '/.env'))->value('PDA_WORKSPACE_DIR') ?? './workspace',
                'Zkontrolujte vlastníka složky workspace a hodnoty PDA_UID a PDA_GID v souboru .env.',
            );
        }

        $checks[] = $this->sandboxCheck();
        $checks[] = $this->check(
            'Runner (automatická kontrola)',
            $this->system->capture([PHP_BINARY, $this->system->rootDir . '/bin/runner', 'status'])[0] === 0,
            'běží',
            'Runner neběží. Spusťte: ./pda start (Windows: .\pda start)',
        );

        return $checks;
    }

    /** A real run with the same restrictions that student code gets. */
    /** @return Check */
    private function sandboxCheck(): array
    {
        $sandbox = new DockerSandbox(sys_get_temp_dir(), 'diagnostics');
        try {
            $result = $sandbox->run($this->system->rootDir . '/courses', ['-r', 'echo "ready";'], fn (): bool => false);
            $ok = $result->stdout === 'ready';
        } catch (SandboxFailure) {
            $ok = false;
        }

        return $this->check(
            'Testovací kontejner',
            $ok,
            'spustil se bez sítě a s omezeními',
            'Kontejner pro kontrolu se nespustil. Spusťte: ./pda update (Windows: .\pda update)',
        );
    }

    /** @return Check */
    private function check(string $name, bool $ok, string $detail, string $advice): array
    {
        return ['name' => $name, 'ok' => $ok, 'detail' => $ok ? $detail : $advice];
    }
}
