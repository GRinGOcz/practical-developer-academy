<?php

declare(strict_types=1);

namespace Pda\Runner;

use FilesystemIterator;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;

/**
 * A copy of the workspace taken at the start of a check. Anything that could lead outside the
 * folder, or is unreasonably large, is refused.
 */
final class Snapshot
{
    public const MAX_FILES = 2000;
    public const MAX_BYTES = 32 * 1024 * 1024;

    /**
     * @param string $source a folder the caller has already confined to an allowed root
     * @return string hash of names and contents
     */
    public function copy(string $source, string $destination): string
    {
        // Each entry is compared with its real path below, so the starting point must be one too.
        $source = realpath($source) ?: throw new RuntimeException('Pracovní složka neexistuje.');
        $this->directory($destination);
        $filter = new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
            // Version control data and secrets never leave the workspace.
            static fn (SplFileInfo $file): bool
                => $file->getFilename() !== '.git' && !str_starts_with($file->getFilename(), '.env'),
        );

        $hashes = [];
        $files = 0;
        $bytes = 0;
        /** @var SplFileInfo $file */
        foreach (new RecursiveIteratorIterator($filter, RecursiveIteratorIterator::SELF_FIRST) as $file) {
            $path = $file->getPathname();
            $relative = substr($path, strlen($source) + 1);
            // On Linux and macOS a backslash is an ordinary character of a file name; turning
            // it into a separator would write the copy outside its folder.
            if (DIRECTORY_SEPARATOR === '\\') {
                $relative = str_replace('\\', '/', $relative);
            }
            if (array_intersect(explode('/', $relative), ['', '.', '..']) !== []) {
                throw new RuntimeException('Název souboru obsahuje nepovolené znaky.');
            }
            // A Windows junction is not a "link", but its real path leads elsewhere.
            if ($file->isLink() || realpath($path) !== $path) {
                throw new RuntimeException("Pracovní složka obsahuje odkaz, který nelze zkontrolovat: $relative");
            }
            if (preg_match('/[\x00-\x1f]/', $relative) === 1) {
                throw new RuntimeException('Název souboru obsahuje nepovolené znaky.');
            }
            if ($file->isDir()) {
                $this->directory("$destination/$relative");
                continue;
            }
            if (!$file->isFile()) {
                throw new RuntimeException("Pracovní složka obsahuje zvláštní soubor: $relative");
            }
            if (++$files > self::MAX_FILES || ($bytes += $file->getSize()) > self::MAX_BYTES) {
                throw new RuntimeException('Pracovní složka je příliš velká (nejvýše 2000 souborů a 32 MB).');
            }
            // Read at most the size just accounted for: the file may still be growing.
            $contents = file_get_contents($path, length: self::MAX_BYTES);
            if ($contents === false || file_put_contents("$destination/$relative", $contents) === false) {
                throw new RuntimeException("Soubor nelze zkopírovat: $relative");
            }
            chmod("$destination/$relative", 0o644);
            $hashes[$relative] = hash('sha256', $contents);
        }
        ksort($hashes, SORT_STRING);

        return 'sha256:' . hash('sha256', serialize($hashes));
    }

    /** The sandbox reads the copy as an unprivileged user, so it must be world readable. */
    private function directory(string $path): void
    {
        if (!is_dir($path) && !mkdir($path, 0o755)) {
            throw new RuntimeException('Nelze připravit kopii pracovní složky.');
        }
        chmod($path, 0o755);
    }
}
