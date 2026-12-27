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
        // A test skipped in setUp() never created it.
        if ($this->tmp === '') {
            return;
        }
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->tmp, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            $path = $file->getPathname();
            if ($file->isLink()) {
                // Windows removes a link to a directory only with rmdir(). isDir() cannot tell which
                // kind it is once the target has already been deleted, so try both.
                @unlink($path) || rmdir($path);
            } else {
                $file->isDir() ? rmdir($path) : unlink($path);
            }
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
