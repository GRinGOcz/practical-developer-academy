<?php

declare(strict_types=1);

use Pda\Installer\Commands;
use Pda\Installer\Diagnostics;
use Pda\Installer\System;

require_once dirname(__DIR__, 2) . '/runner/autoload.php';
foreach (['System', 'Settings', 'Diagnostics', 'DesktopShortcut', 'Commands'] as $class) {
    require_once __DIR__ . "/$class.php";
}

return static function (string $command, bool $deleteData = false, ?string $argument = null): int {
    $system = new System(dirname(__DIR__, 2));
    $commands = new Commands($system);

    $usage = 'Použití (Windows: .\pda místo ./pda): '
        . './pda install|start|open|stop|status|update|diagnostics|'
        . 'export [soubor]|import <soubor>|serve <lekce>|uninstall [--delete-data]';

    try {
        if ($command === 'help') {
            echo $usage, "\n";
            return 0;
        }
        if ($command === 'diagnostics') {
            $checks = (new Diagnostics($system))->report();
            foreach ($checks as $check) {
                printf("[%s] %s: %s\n", $check['ok'] ? 'OK' : 'CHYBA', $check['name'], $check['detail']);
            }
            return in_array(false, array_column($checks, 'ok'), true) ? 1 : 0;
        }

        match ($command) {
            'install' => $commands->install(),
            'update' => $commands->update(),
            'start' => $commands->start(),
            'open' => $commands->open(),
            'stop' => $commands->stop(),
            'status' => $commands->status(),
            'uninstall' => $commands->uninstall($deleteData),
            'export' => $commands->export($argument),
            'import' => $commands->import($argument),
            'serve' => $commands->serve($argument),
            default => throw new InvalidArgumentException($usage),
        };

        return 0;
    } catch (Throwable $exception) {
        fwrite(STDERR, $exception->getMessage() . "\n");
        return 1;
    }
};
