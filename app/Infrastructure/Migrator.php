<?php

declare(strict_types=1);

namespace Pda\Infrastructure;

use PDO;
use RuntimeException;
use Throwable;

final readonly class Migrator
{
    public function __construct(private PDO $pdo, private string $migrationsDir)
    {
    }

    /**
     * Applies pending migrations. An already initialised database is backed up first.
     *
     * @return list<string> applied versions
     */
    public function migrate(?string $backupDir = null): array
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS schema_migrations (version TEXT PRIMARY KEY, applied_at TEXT NOT NULL)',
        );

        $statement = $this->pdo->query('SELECT version FROM schema_migrations');
        $applied = $statement === false ? [] : $statement->fetchAll(PDO::FETCH_COLUMN);

        $files = glob($this->migrationsDir . '/*.sql') ?: [];
        sort($files);
        $pending = [];
        foreach ($files as $file) {
            $version = basename($file, '.sql');
            if (!in_array($version, $applied, true)) {
                $pending[$version] = $file;
            }
        }

        $unknown = array_diff($applied, array_map(static fn (string $f): string => basename($f, '.sql'), $files));
        if ($unknown !== []) {
            throw new RuntimeException('Databáze pochází z novější verze aplikace, migrace se neprovedly.');
        }

        if ($pending !== [] && $applied !== [] && $backupDir !== null) {
            $this->backup($backupDir);
        }

        foreach ($pending as $version => $file) {
            $this->apply($version, $file);
        }

        return array_keys($pending);
    }

    private function apply(string $version, string $file): void
    {
        $sql = file_get_contents($file);
        if ($sql === false) {
            throw new RuntimeException('Nelze přečíst migraci ' . $version);
        }

        $this->pdo->beginTransaction();
        try {
            $this->pdo->exec($sql);
            $statement = $this->pdo->prepare('INSERT INTO schema_migrations (version, applied_at) VALUES (?, ?)');
            $statement->execute([$version, gmdate('c')]);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }
    }

    /** A consistent copy of the whole database, kept beside it. */
    public function backup(string $backupDir): void
    {
        Directory::ensure($backupDir);
        $target = $backupDir . '/academy-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.sqlite';
        $this->pdo->prepare('VACUUM INTO ?')->execute([$target]);
    }
}
