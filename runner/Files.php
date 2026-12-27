<?php

declare(strict_types=1);

namespace Pda\Runner;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

final class Files
{
    /** Deletes the runner's own temporary directory. Links are removed, never followed. */
    public static function delete(string $directory): void
    {
        if (!is_dir($directory) || is_link($directory)) {
            return;
        }
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            $path = $file->getPathname();
            $file->isDir() && !$file->isLink() ? @rmdir($path) : (@unlink($path) || @rmdir($path));
        }
        @rmdir($directory);
    }
}
