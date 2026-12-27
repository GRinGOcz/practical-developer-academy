<?php

declare(strict_types=1);

namespace Pda\Infrastructure;

use Throwable;

final readonly class Logger
{
    public function __construct(private string $path)
    {
    }

    public function error(Throwable $exception): void
    {
        $line = sprintf(
            "[%s] %s: %s in %s:%d\n",
            gmdate('c'),
            $exception::class,
            str_replace(["\r", "\n"], ' ', $exception->getMessage()),
            $exception->getFile(),
            $exception->getLine(),
        );

        if (!str_starts_with($this->path, 'php://')) {
            Directory::ensure(dirname($this->path));
        }
        if (@file_put_contents($this->path, $line, FILE_APPEND) === false) {
            error_log(rtrim($line));
        }
    }
}
