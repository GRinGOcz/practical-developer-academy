<?php

declare(strict_types=1);

namespace Pda\Installer;

use Pda\Runner\DockerSandbox;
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
        $this->requireOwnInstallation();
        $this->prepareHost();
        $port = $this->choosePort();

        $this->say('Připravuji aplikaci. Poprvé je potřeba internet (stahují se obrazy a knihovny).');
        $this->compose(['build'], 'Sestavení aplikace selhalo. Zkontrolujte připojení k internetu a výpis výše.');
        $this->pullSandboxImage();
        $this->up($port);
        $this->createShortcut();

        $this->say("Hotovo. Akademie běží na http://127.0.0.1:$port");
    }

    /** Rebuilds from the current files. The running version stays up if the build fails. */
    public function update(): void
    {
        $this->requirePrerequisites();
        $this->requireOwnInstallation();
        $this->prepareHost();
        $port = $this->choosePort();
        $this->compose(['build'], 'Sestavení selhalo, dosavadní verze zůstala beze změny.');
        $this->pullSandboxImage();
        // The runner must not keep running the previous version of the code.
        $this->runner('stop');
        $this->up($port);
        $this->say('Aktualizováno. Pokrok zůstal zachován.');
    }

    public function start(): void
    {
        $this->requirePrerequisites();
        $this->requireOwnInstallation();
        $this->prepareHost();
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
        $this->requireOwnInstallation(mayTakeOver: false);
        $this->runner('stop');
        $this->compose(['stop'], 'Aplikaci se nepodařilo zastavit.');
        $this->say('Zastaveno. Pokrok zůstal uložen.');
    }

    public function status(): void
    {
        $this->compose(['ps', '--all'], 'Nelze zjistit stav. Běží Docker?');
        $this->system->passThrough([PHP_BINARY, $this->system->rootDir . '/bin/runner', 'status']);
    }

    public function uninstall(bool $deleteData): void
    {
        $this->requireOwnInstallation(mayTakeOver: false);
        if ($deleteData) {
            $this->say('Tím trvale smažete databázi s pokrokem i její zálohy. Pro potvrzení napište SMAZAT:');
            if ($this->system->ask() !== 'SMAZAT') {
                throw new RuntimeException('Nepotvrzeno, nic nebylo smazáno.');
            }
        }

        $command = ['down', '--rmi', 'all'];
        if ($deleteData) {
            $command[] = '--volumes';
        }
        $this->runner('stop');
        $this->compose($command, 'Odinstalace selhala.');

        $shortcut = $this->shortcutPath();
        if ($shortcut !== null && is_file($shortcut)) {
            unlink($shortcut);
        }
        $this->say($deleteData ? 'Odinstalováno včetně dat.' : 'Odinstalováno. Data zůstala v Docker volume.');
    }

    /**
     * There is one academy per computer: the containers and the data volume have fixed names.
     * A second copy of this folder must not take over, stop or delete the first one unnoticed.
     */
    public function requireOwnInstallation(bool $mayTakeOver = true): void
    {
        $normalize = static function (string $path): string {
            $path = realpath($path) ?: $path;

            return PHP_OS_FAMILY === 'Windows' ? strtolower(str_replace('/', '\\', $path)) : $path;
        };
        [$code, $folders] = $this->system->capture([
            'docker', 'ps', '--all', '--filter', 'label=com.docker.compose.project=pda',
            '--format', '{{.Label "com.docker.compose.project.working_dir"}}',
        ]);
        $moved = null;
        $own = false;
        foreach ($code === 0 ? array_unique(array_filter(explode("\n", $folders))) : [] as $folder) {
            $folder = trim($folder);
            if ($normalize($folder) === $normalize($this->system->rootDir)) {
                $own = true;
            } elseif (is_dir($folder)) {
                throw new RuntimeException(
                    "Akademie už je nainstalovaná v jiné složce: $folder\n"
                    . 'Pracujte s ní tam. Chcete-li ji nahradit touto složkou, spusťte tam nejdřív ./pda uninstall '
                    . '(data zůstanou) a sem zkopírujte její soubor .env a složku workspace.',
                );
            } else {
                $moved = $folder;
            }
        }
        // A folder that has been set up before has its token; so has one copied from it.
        if ($own || $this->settings->has('PDA_RUNNER_TOKEN')) {
            return;
        }
        [$volume] = $this->system->capture(['docker', 'volume', 'inspect', 'pda_data']);
        if ($volume !== 0 && $moved === null) {
            return;
        }
        $found = 'Na počítači jsou data akademie, která nevznikla v této složce'
            . ($moved === null ? '.' : " (dřívější složka $moved už neexistuje).");
        if (!$mayTakeOver) {
            throw new RuntimeException("$found Z této složky je nezastavím ani nesmažu.");
        }
        $this->say("$found Pokrok v nich zůstane, ale vlastní kód je ve složce workspace té původní "
            . 'instalace. Zkopírujte ji sem spolu se souborem .env. Pokračovat i tak? Napište PREVZIT:');
        if ($this->system->ask() !== 'PREVZIT') {
            throw new RuntimeException('Nepotvrzeno, nic jsem nezměnil.');
        }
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

    /** Saves a data export (progress, attempts, check history) as JSON. No secrets, no code. */
    /** The practice server of the first lessons: the student's own folder, on this computer only. */
    public function serve(?string $lessonId): void
    {
        if ($lessonId === null || preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/D', $lessonId) !== 1) {
            throw new RuntimeException('Napište, kterou lekci zobrazit, například: ./pda serve setup-001');
        }
        $workspace = (new Settings($this->system->rootDir . '/.env'))->value('PDA_WORKSPACE_DIR')
            ?? $this->system->rootDir . '/workspace';
        $directory = self::practiceDirectory("$workspace/web-development", $lessonId);
        if ($directory === null) {
            throw new RuntimeException(
                "Složka neexistuje: $workspace/web-development/$lessonId\nVytvořte ji v lekci v záložce Zadání.",
            );
        }
        $this->say("Zobrazuji složku $directory");
        $this->say('PHP z ní běží přímo na vašem počítači s vašimi právy, ne v izolovaném kontejneru: '
            . 'zobrazujte jen vlastní kód.');
        $this->say('Server běží na http://127.0.0.1:8000 a ukazuje jen tento počítač. Ukončíte ho Ctrl+C.');
        $router = __DIR__ . '/serve-router.php';
        // A beginner has to see the error on the page; the computer's php.ini may hide it.
        $show = ['-d', 'display_errors=1', '-d', 'error_reporting=-1', '-d', 'log_errors=1'];
        $this->system->passThrough([PHP_BINARY, ...$show, '-S', '127.0.0.1:8000', '-t', $directory, $router]);
    }

    /**
     * The folder the student works in: the newest copy of the lesson, the same one the application
     * shows. A copy can be named exactly, and "-1" means the first folder.
     */
    public static function practiceDirectory(string $courseDir, string $name): ?string
    {
        for ($number = 99; $number >= 2; $number--) {
            if (is_dir("$courseDir/$name-$number")) {
                return "$courseDir/$name-$number";
            }
        }
        if (!is_dir("$courseDir/$name") && str_ends_with($name, '-1')) {
            $name = substr($name, 0, -2);
        }

        return is_dir("$courseDir/$name") ? "$courseDir/$name" : null;
    }

    public function export(?string $file): void
    {
        $file ??= 'pda-export-' . date('Ymd-His') . '.json';
        if (file_exists($file)) {
            throw new RuntimeException("Soubor $file už existuje, nepřepíšu ho.");
        }
        [$code, $json] = $this->system->capture(['docker', 'compose', 'exec', '-T', 'app', 'php', '/app/bin/export']);
        if ($code !== 0 || !json_validate($json) || file_put_contents($file, $json . "\n") === false) {
            throw new RuntimeException('Export se nezdařil. Běží aplikace? ' . $json);
        }
        $this->say("Data uložena do $file. Vlastní kód v pracovní složce zálohujte zvlášť.");
    }

    /** Adds the progress of an export that is missing here. Nothing of the workspace changes. */
    public function import(?string $file): void
    {
        $path = $file === null ? false : realpath($file);
        if ($path === false || !is_file($path)) {
            throw new RuntimeException('Zadejte existující soubor z příkazu export: ./pda import <soubor>');
        }
        $this->requireOwnInstallation();
        [$code, $output] = $this->system->feed(
            ['docker', 'compose', 'exec', '-T', 'app', 'php', '/app/bin/import'],
            $path,
        );
        if ($code !== 0) {
            throw new RuntimeException($output . "\nBěží aplikace a je aktuální? (./pda update)");
        }
        $this->say($output);
        $this->say('Pracovní složky jsem neměnil, vlastní kód si přeneste sami.');
    }

    /** Checks run in this image with networking off; it has to be present beforehand. */
    private function pullSandboxImage(): void
    {
        [$code] = $this->system->capture(['docker', 'image', 'inspect', DockerSandbox::IMAGE]);
        if ($code !== 0 && $this->system->passThrough(['docker', 'pull', DockerSandbox::IMAGE]) !== 0) {
            throw new RuntimeException('Nepodařilo se stáhnout image pro testování. Zkontrolujte internet.');
        }
    }

    private function runner(string $command): void
    {
        if ($this->system->passThrough([PHP_BINARY, $this->system->rootDir . '/bin/runner', $command]) !== 0) {
            throw new RuntimeException('Runner se nepodařilo ovládnout, automatická kontrola nebude fungovat.');
        }
    }

    /** The workspace folder on this computer and the user the container has to run as. */
    private function prepareHost(): void
    {
        // Installations made earlier have a file everyone on the computer can read.
        $this->settings->restrict();
        $workspace = $this->settings->value('PDA_WORKSPACE_DIR');
        $directory = $workspace ?? $this->system->rootDir . '/workspace';
        if (!is_dir($directory) && !@mkdir($directory, 0o755, true) && !is_dir($directory)) {
            throw new RuntimeException("Nelze vytvořit pracovní složku $directory.");
        }
        if ($workspace === null) {
            $this->settings->append('PDA_WORKSPACE_DIR', $directory);
        }

        // Docker Desktop on Windows maps file ownership by itself.
        if (!$this->settings->has('PDA_RUNNER_TOKEN')) {
            $this->settings->append('PDA_RUNNER_TOKEN', bin2hex(random_bytes(32)));
        }

        if (PHP_OS_FAMILY === 'Windows' || $this->settings->has('PDA_UID')) {
            return;
        }
        [, $security] = $this->system->capture(['docker', 'info', '--format', '{{.SecurityOptions}}']);
        [$userCode, $user] = $this->system->capture(['id', '-u']);
        [$groupCode, $group] = $this->system->capture(['id', '-g']);
        if ($userCode !== 0 || $groupCode !== 0 || !ctype_digit($user) || !ctype_digit($group)) {
            throw new RuntimeException('Nepodařilo se zjistit číslo vašeho uživatele.');
        }
        // In rootless Docker the container's root is the current user.
        if (str_contains($security, 'rootless')) {
            [$user, $group] = ['0', '0'];
        } elseif ($user === '0') {
            throw new RuntimeException('Nespouštějte instalaci přes sudo ani jako root, soubory by nepatřily vám.');
        }
        $this->settings->append('PDA_UID', $user);
        $this->settings->append('PDA_GID', $group);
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

        // Our own container may already be running without a saved port.
        [$code, $published] = $this->system->capture(['docker', 'compose', 'port', 'app', '8080']);
        if ($code === 0 && preg_match('/^127\.0\.0\.1:([1-9]\d{3,4})$/D', $published, $match) === 1) {
            $this->settings->savePort((int) $match[1]);
            return (int) $match[1];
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
        $this->runner('start');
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
            $this->say('Zástupce pro tento systém se zatím nevytváří. Spouštějte: ./pda open (Windows: .\pda open)');
            return;
        }
        $directory = dirname($path);
        if (
            (!is_dir($directory) && !@mkdir($directory, 0o755, true))
            || file_put_contents($path, DesktopShortcut::contents(PHP_BINARY, $this->system->rootDir)) === false
        ) {
            $this->say('Zástupce v nabídce se nepodařilo vytvořit. Spouštějte: ./pda open (Windows: .\pda open)');
            return;
        }
        $this->say('Zástupce přidán do nabídky aplikací.');
    }

    private function say(string $message): void
    {
        echo $message, "\n";
    }
}
