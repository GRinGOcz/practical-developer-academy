<?php

declare(strict_types=1);

namespace Pda\Installer;

use RuntimeException;

/** Install, start and stop. One implementation for every operating system. */
final readonly class Commands
{
    private Settings $settings;

    public function __construct(private System $system)
    {
        $this->settings = new Settings($system->rootDir . '/.env');
    }

    public function install(): void
    {
        $this->requirePrerequisites();
        $port = $this->choosePort();

        $this->say('Připravuji aplikaci. Poprvé je potřeba internet (stahují se obrazy a knihovny).');
        $this->compose(['build'], 'Sestavení aplikace selhalo. Zkontrolujte připojení k internetu a výpis výše.');
        $this->up($port);
        $this->createShortcut();

        $this->say("Hotovo. Akademie běží na http://127.0.0.1:$port");
        $this->say('Automatická kontrola řešení v této verzi ještě není (runner zatím neexistuje).');
    }

    /** Rebuilds from the current files. The running version stays up if the build fails. */
    public function update(): void
    {
        $this->requirePrerequisites();
        $port = $this->choosePort();
        $this->compose(['build'], 'Sestavení selhalo, dosavadní verze zůstala beze změny.');
        $this->up($port);
        $this->say('Aktualizováno. Pokrok zůstal zachován.');
    }

    public function start(): void
    {
        $this->requirePrerequisites();
        $port = $this->choosePort();
        $this->up($port);
        $this->say("Akademie běží na http://127.0.0.1:$port");
    }

    public function open(): void
    {
        $this->start();
        $url = 'http://127.0.0.1:' . ($this->settings->port() ?? Settings::DEFAULT_PORT);
        $this->system->capture(match (PHP_OS_FAMILY) {
            'Windows' => ['rundll32', 'url.dll,FileProtocolHandler', $url],
            'Darwin' => ['open', $url],
            default => ['xdg-open', $url],
        });
    }

    public function stop(): void
    {
        $this->compose(['stop'], 'Aplikaci se nepodařilo zastavit.');
        $this->say('Zastaveno. Pokrok zůstal uložen.');
    }

    public function status(): void
    {
        $this->compose(['ps', '--all'], 'Nelze zjistit stav. Běží Docker?');
    }

    public function uninstall(bool $deleteData): void
    {
        if ($deleteData) {
            $this->say('Tím trvale smažete databázi s pokrokem i její zálohy. Pro potvrzení napište SMAZAT:');
            if (trim((string) fgets(STDIN)) !== 'SMAZAT') {
                throw new RuntimeException('Nepotvrzeno, nic nebylo smazáno.');
            }
        }

        $command = ['down', '--rmi', 'all'];
        if ($deleteData) {
            $command[] = '--volumes';
        }
        $this->compose($command, 'Odinstalace selhala.');

        $shortcut = $this->shortcutPath();
        if ($shortcut !== null && is_file($shortcut)) {
            unlink($shortcut);
        }
        $this->say($deleteData ? 'Odinstalováno včetně dat.' : 'Odinstalováno. Data zůstala v Docker volume.');
    }

    private function requirePrerequisites(): void
    {
        $failed = array_filter((new Diagnostics($this->system))->prerequisites(), fn (array $c): bool => !$c['ok']);
        if ($failed !== []) {
            throw new RuntimeException(implode("\n", array_map(
                static fn (array $c): string => "{$c['name']}: {$c['detail']}",
                $failed,
            )));
        }
    }

    /** Keeps the configured port; on first run picks a free one. */
    private function choosePort(): int
    {
        $configured = $this->settings->port();
        if ($configured !== null) {
            if (!$this->system->isPortFree($configured) && !$this->system->isHealthy($configured)) {
                throw new RuntimeException(
                    "Port $configured používá jiný program. Zavřete ho, nebo v souboru .env změňte PDA_PORT.",
                );
            }
            return $configured;
        }

        for ($port = Settings::DEFAULT_PORT; $port < Settings::DEFAULT_PORT + 50; $port++) {
            if ($this->system->isPortFree($port)) {
                $this->settings->savePort($port);
                return $port;
            }
        }

        throw new RuntimeException('Nenašel jsem volný port od 8080 do 8129. Nastavte PDA_PORT v souboru .env.');
    }

    private function up(int $port): void
    {
        $this->compose(['up', '--detach', '--no-build', '--wait'], 'Spuštění selhalo. Log: docker compose logs app');
        if (!$this->system->isHealthy($port)) {
            throw new RuntimeException("Aplikace na portu $port neodpovídá. Log: docker compose logs app");
        }
    }

    /** @param list<string> $arguments */
    private function compose(array $arguments, string $failure): void
    {
        if ($this->system->passThrough(['docker', 'compose', ...$arguments]) !== 0) {
            throw new RuntimeException($failure);
        }
    }

    private function shortcutPath(): ?string
    {
        return PHP_OS_FAMILY === 'Linux' ? DesktopShortcut::path(getenv()) : null;
    }

    private function createShortcut(): void
    {
        $path = $this->shortcutPath();
        if ($path === null) {
            $this->say('Zástupce pro tento systém se zatím nevytváří. Spouštějte: php bin/pda open');
            return;
        }
        $directory = dirname($path);
        if (
            (!is_dir($directory) && !@mkdir($directory, 0o755, true))
            || file_put_contents($path, DesktopShortcut::contents(PHP_BINARY, $this->system->rootDir)) === false
        ) {
            $this->say('Zástupce v nabídce se nepodařilo vytvořit. Spouštějte: php bin/pda open');
            return;
        }
        $this->say('Zástupce přidán do nabídky aplikací.');
    }

    private function say(string $message): void
    {
        echo $message, "\n";
    }
}
