<?php

declare(strict_types=1);

namespace Pda\Infrastructure;

use PDO;

final class Database
{
    public static function open(string $path): PDO
    {
        if ($path !== ':memory:') {
            Directory::ensure(dirname($path));
        }

        $pdo = new PDO('sqlite:' . $path, options: [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');

        return $pdo;
    }
}
