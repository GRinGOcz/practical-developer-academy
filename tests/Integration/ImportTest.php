<?php

declare(strict_types=1);

namespace Pda\Tests\Integration;

use PDO;
use Pda\Infrastructure\Database;
use Pda\Progress\ProgressImport;
use Pda\Tests\LessonApp;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Moving progress to another installation, through the real export script. */
final class ImportTest extends TestCase
{
    use LessonApp;

    private function database(): PDO
    {
        return Database::open($this->config->databasePath);
    }

    private function export(): string
    {
        putenv('PDA_STORAGE_DIR=' . $this->tmp . '/storage');
        try {
            $output = [];
            $script = escapeshellarg(dirname(__DIR__, 2) . '/bin/export');
            exec(escapeshellarg(PHP_BINARY) . " $script", $output, $exit);
        } finally {
            putenv('PDA_STORAGE_DIR');
        }
        self::assertSame(0, $exit);

        return implode("\n", $output);
    }

    /** @return array{added: array<string, int>, unknownLessons: int} */
    private function import(string $json): array
    {
        return (new ProgressImport($this->database(), ['debian']))->import($json);
    }

    /** @return list<mixed> */
    private function column(string $sql): array
    {
        $statement = $this->database()->query($sql);
        self::assertNotFalse($statement);

        return array_values($statement->fetchAll(PDO::FETCH_COLUMN));
    }

    private function study(): string
    {
        $this->post('reading');
        $this->post('hint');
        $this->post('quiz', ['answers' => $this->correctAnswers()]);
        $this->post('checklist', ['items' => ['runs']]);

        return $this->export();
    }

    /** @return array<string, list<string>> */
    private function correctAnswers(): array
    {
        $file = dirname(__DIR__, 2)
            . '/courses/web-development/fundamentals/01-php-basics/web-001/quiz.json';
        $quiz = json_decode((string) file_get_contents($file), true, 16, JSON_THROW_ON_ERROR);
        self::assertIsArray($quiz);

        return array_column($quiz['questions'], 'correct', 'id');
    }

    private function forgetEverything(): void
    {
        $pdo = $this->database();
        foreach (['quiz_attempts', 'checklist_progress', 'hint_progress', 'lesson_progress'] as $table) {
            $pdo->exec("DELETE FROM $table");
        }
    }

    public function testMissingProgressIsAddedOnce(): void
    {
        $export = $this->study();
        $this->forgetEverything();

        $first = $this->import($export);
        $second = $this->import($export);

        self::assertSame(['lessons' => 1, 'quiz' => 1, 'checklist' => 1, 'hints' => 1, 'runs' => 0], $first['added']);
        self::assertSame(array_fill_keys(array_keys($first['added']), 0), $second['added']);
        self::assertStringContainsString('value="runs" checked', $this->get('completion'));
    }

    public function testWhatIsHereStaysAsItIs(): void
    {
        $export = $this->study();
        $this->forgetEverything();
        $this->post('checklist', ['items' => []]);
        $this->post('checklist', ['items' => ['source']]);
        $this->database()->exec("UPDATE lesson_progress SET started_at = '2000-01-01T00:00:00+00:00'");

        $this->import($export);

        self::assertSame(['source'], $this->column('SELECT item_id FROM checklist_progress'));
        self::assertSame(['2000-01-01T00:00:00+00:00'], $this->column('SELECT started_at FROM lesson_progress'));
        self::assertCount(1, $this->column('SELECT reading_done_at FROM lesson_progress WHERE reading_version > 0'));
    }

    public function testCompletionIsAddedAndNeverTakenAway(): void
    {
        $this->post('reading');
        $this->database()->exec("UPDATE lesson_progress SET state = 'completed', completed_content_version = 1");
        $completed = $this->export();
        $this->database()->exec("UPDATE lesson_progress SET state = 'in_progress', completed_content_version = NULL");
        $unfinished = $this->export();

        $this->import($completed);
        self::assertSame(['completed'], $this->column('SELECT state FROM lesson_progress'));
        self::assertEquals([1], $this->column('SELECT completed_content_version FROM lesson_progress'));

        $this->import($unfinished);
        self::assertSame(['completed'], $this->column('SELECT state FROM lesson_progress'));
    }

    public function testDamagedFileChangesNothing(): void
    {
        $export = $this->study();
        $this->forgetEverything();
        $data = json_decode($export, true, 16, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
        $data['hint_progress'][0]['hint_id'] = '../x';

        try {
            $this->import(json_encode($data, JSON_THROW_ON_ERROR));
            self::fail('A damaged export was accepted.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('hint_id', $exception->getMessage());
        }

        self::assertSame([], $this->column('SELECT lesson_id FROM lesson_progress'));
    }
}
