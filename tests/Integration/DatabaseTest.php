<?php

declare(strict_types=1);

namespace Pda\Tests\Integration;

use PDOException;
use Pda\Infrastructure\Database;
use Pda\Infrastructure\Migrator;
use Pda\Learning\CatalogSync;
use Pda\Learning\CourseLoader;
use Pda\Learning\InvalidManifest;
use Pda\Learning\LessonCatalog;
use Pda\Progress\ProgressRepository;
use Pda\Tests\CourseFixture;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DatabaseTest extends TestCase
{
    use CourseFixture;

    private const MIGRATIONS = __DIR__ . '/../../database/migrations';

    public function testMigrationIsRepeatable(): void
    {
        $migrator = new Migrator(Database::open($this->tmp . '/db/a.sqlite'), self::MIGRATIONS);

        $applied = $migrator->migrate($this->tmp . '/backups');
        self::assertSame(['001_initial', '002_study', '003_testing', '004_environment'], $applied);
        self::assertSame([], $migrator->migrate($this->tmp . '/backups'));
        self::assertDirectoryDoesNotExist($this->tmp . '/backups');
    }

    public function testUpgradeBacksUpExistingData(): void
    {
        $this->writeFile('migrations/001_first.sql', 'CREATE TABLE a (v TEXT);');
        $pdo = Database::open($this->tmp . '/a.sqlite');
        $migrator = new Migrator($pdo, $this->tmp . '/migrations');
        $migrator->migrate($this->tmp . '/backups');
        $pdo->exec("INSERT INTO a VALUES ('keep')");

        $this->writeFile('migrations/002_second.sql', 'CREATE TABLE b (v TEXT);');
        $migrator->migrate($this->tmp . '/backups');

        $backups = glob($this->tmp . '/backups/*.sqlite') ?: [];
        self::assertCount(1, $backups);
        $statement = Database::open($backups[0])->query('SELECT v FROM a');
        self::assertNotFalse($statement);
        self::assertSame('keep', $statement->fetchColumn());
    }

    public function testFailedMigrationLeavesNothingBehind(): void
    {
        $this->writeFile('migrations/001_bad.sql', 'CREATE TABLE a (v TEXT); NOT SQL;');
        $pdo = Database::open(':memory:');
        try {
            (new Migrator($pdo, $this->tmp . '/migrations'))->migrate();
            self::fail('The migration should have failed.');
        } catch (PDOException) {
        }

        $statement = $pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE name = 'a'");
        self::assertNotFalse($statement);
        self::assertSame(0, $statement->fetchColumn());
    }

    public function testRefusesDatabaseFromNewerVersion(): void
    {
        $pdo = Database::open(':memory:');
        (new Migrator($pdo, self::MIGRATIONS))->migrate();
        $pdo->exec("INSERT INTO schema_migrations VALUES ('999_future', 'now')");

        $this->expectException(RuntimeException::class);
        (new Migrator($pdo, self::MIGRATIONS))->migrate();
    }

    public function testRepeatedImportKeepsProgressAndArchivesRemovedLessons(): void
    {
        $pdo = Database::open(':memory:');
        (new Migrator($pdo, self::MIGRATIONS))->migrate();
        $progress = new ProgressRepository($pdo);
        $progress->ensureDefaultProfile();
        $progress->ensureDefaultProfile();
        $this->writeCourse();
        $loader = new CourseLoader();
        $sync = new CatalogSync($pdo);
        $sync->sync($loader->load($this->tmp));
        $pdo->exec("INSERT INTO lesson_progress (profile_id, course_id, lesson_id, state)
            VALUES (1, 'demo', 'demo-002', 'skipped')");

        $sync->sync($loader->load($this->tmp));
        $catalog = new LessonCatalog($pdo);
        self::assertSame(['ready' => 1, 'planned' => 1], $catalog->counts('demo'));

        /** @var array{lessons: list<mixed>} $data */
        $data = json_decode((string) file_get_contents($this->tmp . '/course.json'), true);
        array_pop($data['lessons']);
        $this->writeFile('course.json', (string) json_encode($data));
        $sync->sync($loader->load($this->tmp));

        self::assertNull($catalog->lesson('demo', 'demo-002'));
        self::assertSame(['demo-002' => 'skipped'], $progress->states('demo'));
    }

    public function testInvalidManifestDoesNotReplaceCatalog(): void
    {
        $pdo = Database::open(':memory:');
        (new Migrator($pdo, self::MIGRATIONS))->migrate();
        $this->writeCourse();
        (new CatalogSync($pdo))->sync((new CourseLoader())->load($this->tmp));
        $this->writeCourse(planned: ['status' => 'broken']);

        try {
            (new CatalogSync($pdo))->sync((new CourseLoader())->load($this->tmp));
            self::fail('The manifest should have been rejected.');
        } catch (InvalidManifest) {
        }

        self::assertSame(['ready' => 1, 'planned' => 1], (new LessonCatalog($pdo))->counts('demo'));
    }
}
