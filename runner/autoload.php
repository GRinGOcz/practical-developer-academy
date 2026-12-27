<?php

declare(strict_types=1);

// The runner runs on the student's computer, where there is no Composer and no vendor directory.
spl_autoload_register(static function (string $class): void {
    $prefixes = ['Pda\\Runner\\' => __DIR__, 'Pda\\' => dirname(__DIR__) . '/app'];
    foreach ($prefixes as $prefix => $directory) {
        if (str_starts_with($class, $prefix)) {
            $file = $directory . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require $file;
            }
            return;
        }
    }
});
