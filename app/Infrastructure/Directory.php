<?php

declare(strict_types=1);

namespace Pda\Infrastructure;

use RuntimeException;

final class Directory
{
    public static function ensure(string $path): void
    {
        if (!is_dir($path) && !@mkdir($path, 0o700, true) && !is_dir($path)) {
            throw new RuntimeException('Nelze vytvořit adresář: ' . $path);
        }
    }
}
