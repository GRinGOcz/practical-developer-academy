<?php

declare(strict_types=1);

use Pda\Installer\Commands;
use Pda\Installer\Diagnostics;
use Pda\Installer\System;

foreach (['System', 'Settings', 'Diagnostics', 'DesktopShortcut', 'Commands'] as $class) {
    require_once __DIR__ . "/$class.php";
}

return static function (string $command, bool $deleteData = false): int {
    $system = new System(dirname(__DIR__, 2));
    $commands = new Commands($system);

    try {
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
            default => throw new InvalidArgumentException(
                'Použití: php bin/pda install|start|open|stop|status|update|uninstall [--delete-data]|diagnostics',
            ),
        };

        return 0;
    } catch (Throwable $exception) {
        fwrite(STDERR, $exception->getMessage() . "\n");
        return 1;
    }
};
