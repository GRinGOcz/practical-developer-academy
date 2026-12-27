<?php

declare(strict_types=1);

namespace Pda\Tests;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/** A throwaway directory whose name exercises spaces and diacritics in paths. */
trait TemporaryDirectory
{
    private string $tmp = '';

    protected function setUp(): void
    {
        $path = sys_get_temp_dir() . '/pda test žluť ' . bin2hex(random_bytes(6));
        mkdir($path);
        $this->tmp = (string) realpath($path);
    }

    protected function tearDown(): void
    {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->tmp, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            // Windows removes a link to a directory with rmdir(), other systems with unlink().
            $asDirectory = $file->isDir() && (!$file->isLink() || PHP_OS_FAMILY === 'Windows');
            $asDirectory ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->tmp);
    }

    private function writeFile(string $relative, string $contents): void
    {
        $path = $this->tmp . '/' . $relative;
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), recursive: true);
        }
        file_put_contents($path, $contents);
    }
}
