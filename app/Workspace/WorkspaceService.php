<?php

declare(strict_types=1);

namespace Pda\Workspace;

use FilesystemIterator;
use PDO;
use Pda\Infrastructure\Directory;
use Pda\Progress\ProgressRepository;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;

/**
 * Prepares the student's working folders. The one rule: existing files are never
 * overwritten, moved or deleted.
 */
final readonly class WorkspaceService
{
    public function __construct(private PDO $pdo, private string $workspaceDir, private string $displayDir)
    {
    }

    /** Returns the existing workspace of the lesson, creating it from the starter if there is none. */
    public function prepare(string $courseId, string $lessonId, string $starterDir, int $starterVersion): string
    {
        $relative = $this->recorded($courseId, $lessonId) ?? "$courseId/$lessonId";
        $courseDir = $this->courseDirectory($courseId);
        $target = $courseDir . '/' . basename($relative);
        $install = !file_exists($target) && !is_link($target);
        if ($install) {
            $this->install($starterDir, $courseDir, $target);
        }
        $this->record($courseId, $lessonId, $relative, $starterVersion, $install);

        return $relative;
    }

    /** A fresh copy of the starter beside the earlier work, which stays where it is. */
    public function createCopy(string $courseId, string $lessonId, string $starterDir, int $starterVersion): string
    {
        $courseDir = $this->courseDirectory($courseId);
        for ($number = 2; $number <= 99; $number++) {
            $target = "$courseDir/$lessonId-$number";
            if (!file_exists($target) && !is_link($target)) {
                $this->install($starterDir, $courseDir, $target);
                $this->record($courseId, $lessonId, "$courseId/$lessonId-$number", $starterVersion, true);

                return "$courseId/$lessonId-$number";
            }
        }

        throw new RuntimeException('Kopií této lekce je už příliš mnoho.');
    }

    public function recorded(string $courseId, string $lessonId): ?string
    {
        $statement = $this->pdo->prepare(
            'SELECT relative_path FROM workspaces WHERE profile_id = ? AND course_id = ? AND lesson_id = ?',
        );
        $statement->execute([ProgressRepository::DEFAULT_PROFILE_ID, $courseId, $lessonId]);
        $path = $statement->fetchColumn();

        return is_string($path) ? $path : null;
    }

    /** The path as the student sees it on their own computer. */
    public function displayPath(string $relative): string
    {
        $separator = str_contains($this->displayDir, '\\') ? '\\' : '/';

        return rtrim($this->displayDir, '/\\') . $separator . str_replace('/', $separator, $relative);
    }

    /** A command that opens the folder in VS Code; the path is quoted so a shell takes it literally. */
    public static function editorCommand(string $path): string
    {
        if (preg_match('/^[A-Za-z]:/', $path) === 1 || str_starts_with($path, '\\\\')) {
            // Double quotes work in both cmd and PowerShell; only $ and ` are expanded by the latter.
            return strpbrk($path, '$`') === false ? "code \"$path\"" : "code '" . str_replace("'", "''", $path) . "'";
        }

        return "code '" . str_replace("'", "'\\''", $path) . "'";
    }

    private function courseDirectory(string $courseId): string
    {
        Directory::ensure($this->workspaceDir);
        $path = $this->workspaceDir . '/' . $courseId;
        if (is_link($path)) {
            throw new RuntimeException('Složka kurzu v pracovním adresáři je odkaz, nic jsem nevytvořil.');
        }
        if (!is_dir($path) && !@mkdir($path, 0o775) && !is_dir($path)) {
            throw new RuntimeException('Do pracovního adresáře nelze zapisovat.');
        }

        return $path;
    }

    /** Copies into a temporary folder and renames it, so a half-made workspace never appears. */
    private function install(string $starterDir, string $courseDir, string $target): void
    {
        $temporary = $courseDir . '/.pda-new-' . bin2hex(random_bytes(6));
        if (!@mkdir($temporary, 0o775)) {
            throw new RuntimeException('Do pracovního adresáře nelze zapisovat.');
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($starterDir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST,
        );
        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            $relative = substr($file->getPathname(), strlen($starterDir) + 1);
            $destination = $temporary . '/' . $relative;
            $copied = !$file->isLink() && ($file->isDir()
                ? @mkdir($destination, 0o775)
                : @copy($file->getPathname(), $destination));
            if (!$copied) {
                throw new RuntimeException('Starter se nepodařilo zkopírovat: ' . $relative);
            }
        }

        if (!@rename($temporary, $target)) {
            throw new RuntimeException('Pracovní složku se nepodařilo vytvořit.');
        }
    }

    /** @param bool $installed whether the folder has just been filled from the starter of this version */
    private function record(
        string $courseId,
        string $lessonId,
        string $relative,
        int $starterVersion,
        bool $installed,
    ): void {
        $keep = $installed ? 'excluded.starter_version' : 'starter_version';
        $now = gmdate('c');
        $this->pdo->prepare(
            'INSERT INTO workspaces (profile_id, course_id, lesson_id, relative_path, starter_version,
                 created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)
             ON CONFLICT (profile_id, course_id, lesson_id) DO UPDATE SET
                 relative_path = excluded.relative_path, updated_at = excluded.updated_at,
                 starter_version = ' . $keep,
        )->execute([
            ProgressRepository::DEFAULT_PROFILE_ID, $courseId, $lessonId, $relative, $starterVersion, $now, $now,
        ]);
    }
}
