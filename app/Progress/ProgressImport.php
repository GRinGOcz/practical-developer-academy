<?php

declare(strict_types=1);

namespace Pda\Progress;

use JsonException;
use PDO;
use PDOStatement;
use RuntimeException;
use Throwable;

/**
 * Adds to this installation the progress of an export that it does not have yet. What is here
 * already stays as it is. Workspaces are not touched: an export holds none of the code.
 */
final class ProgressImport
{
    private const PROFILE = ProgressRepository::DEFAULT_PROFILE_ID;
    private const RUN_STATUSES = ['passed', 'failed', 'error', 'timeout', 'cancelled'];
    private const TIME = '/^\d{4}-\d{2}-\d{2}T[0-9:+.Z-]{8,30}$/D';

    /** @var array<string, int> */
    private array $added = [];
    /** @var array<string, true> "course/lesson" the export has and this course does not */
    private array $unknown = [];

    /** @param list<string> $environments IDs the student may choose */
    public function __construct(private readonly PDO $pdo, private readonly array $environments)
    {
    }

    /**
     * All or nothing: one invalid value and the database stays untouched.
     *
     * @return array{added: array<string, int>, unknownLessons: int}
     */
    public function import(string $json): array
    {
        try {
            $data = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new RuntimeException('Soubor není platný JSON.');
        }
        if (!is_array($data) || ($data['formatVersion'] ?? null) !== 1) {
            throw new RuntimeException('Soubor není export akademie, nebo je z jiné verze formátu.');
        }
        $this->added = ['lessons' => 0, 'quiz' => 0, 'checklist' => 0, 'hints' => 0, 'runs' => 0];
        $this->unknown = [];

        $this->pdo->beginTransaction();
        try {
            $this->environment($this->rows($data, 'profiles'));
            $this->lessons($this->rows($data, 'lesson_progress'));
            $this->quiz($this->rows($data, 'quiz_attempts'));
            $this->checklist($this->rows($data, 'checklist_progress'));
            $this->hints($this->rows($data, 'hint_progress'));
            $this->runs($this->rows($data, 'test_runs'), $this->rows($data, 'test_results'));
            $this->pdo->commit();
        } catch (Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }

        return ['added' => $this->added, 'unknownLessons' => count($this->unknown)];
    }

    /** @param list<array<mixed>> $profiles */
    private function environment(array $profiles): void
    {
        $chosen = $profiles[0]['environment_id'] ?? null;
        if (is_string($chosen) && in_array($chosen, $this->environments, true)) {
            $this->run('UPDATE profiles SET environment_id = ? WHERE id = ? AND environment_id IS NULL', [
                $chosen, self::PROFILE,
            ]);
        }
    }

    /**
     * A missing lesson is added. In an existing one only empty values are filled in, and the one
     * change of state is from unfinished to completed.
     *
     * @param list<array<mixed>> $rows
     */
    private function lessons(array $rows): void
    {
        foreach ($rows as $row) {
            $key = $this->lesson($row);
            if ($key === null) {
                continue;
            }
            $state = $this->oneOf($row, 'state', ['not_started', 'in_progress', 'completed', 'skipped']);
            $new = [
                'reading_done_at' => $this->time($row, 'reading_done_at'),
                'reading_version' => $this->number($row, 'reading_version'),
                'started_at' => $this->time($row, 'started_at'),
                'completed_at' => $this->time($row, 'completed_at'),
                'skipped_at' => $this->time($row, 'skipped_at'),
                'last_opened_at' => $this->time($row, 'last_opened_at'),
                'completed_content_version' => $this->number($row, 'completed_content_version'),
                'completed_test_suite_version' => $this->number($row, 'completed_test_suite_version'),
            ];
            $columns = implode(', ', array_keys($new));
            $current = $this->run(
                "SELECT state, $columns FROM lesson_progress
                 WHERE profile_id = ? AND course_id = ? AND lesson_id = ?",
                [self::PROFILE, ...$key],
            )->fetch();
            if (!is_array($current)) {
                $this->insert('lesson_progress', [
                    'profile_id' => self::PROFILE, 'course_id' => $key[0], 'lesson_id' => $key[1],
                    'state' => $state,
                ] + $new);
                $this->added['lessons']++;
                continue;
            }
            $completes = $state === 'completed' && $current['state'] !== 'completed';
            $changes = [];
            foreach ($new as $column => $value) {
                // Versions of a completion belong to it: never mix them with another one.
                $ofCompletion = str_starts_with($column, 'completed_');
                $fill = $ofCompletion ? $completes : $current[$column] === null && $column !== 'skipped_at';
                if ($fill && $value !== null) {
                    $changes[$column] = $value;
                }
            }
            if ($completes) {
                $changes = ['state' => 'completed', 'skipped_at' => null] + $changes;
            }
            if ($changes !== []) {
                $set = implode(', ', array_map(static fn (string $c): string => "$c = ?", array_keys($changes)));
                $this->run(
                    "UPDATE lesson_progress SET $set WHERE profile_id = ? AND course_id = ? AND lesson_id = ?",
                    [...array_values($changes), self::PROFILE, ...$key],
                );
                $this->added['lessons']++;
            }
        }
    }

    /**
     * The last attempt is the one shown, so older ones from elsewhere are added only to a lesson
     * that has none here.
     *
     * @param list<array<mixed>> $rows
     */
    private function quiz(array $rows): void
    {
        $answered = $this->lessonsWith('quiz_attempts');
        usort($rows, static fn (array $a, array $b): int => ($a['id'] ?? 0) <=> ($b['id'] ?? 0));
        foreach ($rows as $row) {
            $key = $this->lesson($row);
            if ($key === null || isset($answered["$key[0]/$key[1]"])) {
                continue;
            }
            $this->insert('quiz_attempts', [
                'profile_id' => self::PROFILE, 'course_id' => $key[0], 'lesson_id' => $key[1],
                'quiz_version' => $this->number($row, 'quiz_version', true),
                'score' => $this->number($row, 'score', true),
                'max_score' => $this->number($row, 'max_score', true),
                'passed' => $this->number($row, 'passed', true),
                'answers_json' => $this->answers($row),
                'created_at' => $this->time($row, 'created_at', true),
            ]);
            $this->added['quiz']++;
        }
    }

    /**
     * An unticked item here may be deliberate: a lesson with any tick keeps its own list.
     *
     * @param list<array<mixed>> $rows
     */
    private function checklist(array $rows): void
    {
        $ticked = $this->lessonsWith('checklist_progress');
        foreach ($rows as $row) {
            $key = $this->lesson($row);
            if ($key === null || isset($ticked["$key[0]/$key[1]"])) {
                continue;
            }
            $this->added['checklist'] += $this->insert('checklist_progress', [
                'profile_id' => self::PROFILE, 'course_id' => $key[0], 'lesson_id' => $key[1],
                'item_id' => $this->slug($row, 'item_id'),
                'checked_at' => $this->time($row, 'checked_at', true),
                'content_version' => $this->number($row, 'content_version', true),
            ]);
        }
    }

    /** @param list<array<mixed>> $rows */
    private function hints(array $rows): void
    {
        foreach ($rows as $row) {
            $key = $this->lesson($row);
            if ($key !== null) {
                $this->added['hints'] += $this->insert('hint_progress', [
                    'profile_id' => self::PROFILE, 'course_id' => $key[0], 'lesson_id' => $key[1],
                    'hint_id' => $this->slug($row, 'hint_id'),
                    'revealed_at' => $this->time($row, 'revealed_at', true),
                ]);
            }
        }
    }

    /**
     * Finished checks only, each with its results.
     *
     * @param list<array<mixed>> $runs
     * @param list<array<mixed>> $results
     */
    private function runs(array $runs, array $results): void
    {
        $new = [];
        foreach ($runs as $row) {
            $key = $this->lesson($row);
            if ($key === null || !in_array($row['status'] ?? null, self::RUN_STATUSES, true)) {
                continue;
            }
            $id = $this->text($row, 'id', 32);
            $inserted = $this->insert('test_runs', [
                'id' => $id, 'profile_id' => self::PROFILE, 'course_id' => $key[0], 'lesson_id' => $key[1],
                'workspace_path' => $this->text($row, 'workspace_path', 200),
                'content_version' => $this->number($row, 'content_version', true),
                'suite_version' => $this->number($row, 'suite_version', true),
                'runner_profile' => $this->slug($row, 'runner_profile'),
                'status' => $this->oneOf($row, 'status', self::RUN_STATUSES),
                'source_hash' => $this->optionalText($row, 'source_hash', 80),
                'queued_at' => $this->number($row, 'queued_at', true),
                'started_at' => $this->number($row, 'started_at'),
                'finished_at' => $this->number($row, 'finished_at'),
                'required_total' => $this->number($row, 'required_total'),
                'required_passed' => $this->number($row, 'required_passed'),
                'summary' => $this->optionalText($row, 'summary', 2000),
            ]);
            if ($inserted === 1) {
                $new[$id] = true;
                $this->added['runs']++;
            }
        }
        foreach ($results as $row) {
            $id = $row['run_id'] ?? null;
            if (is_string($id) && isset($new[$id])) {
                $this->insert('test_results', [
                    'run_id' => $id,
                    'case_id' => $this->slug($row, 'case_id'),
                    'position' => $this->number($row, 'position', true),
                    'label' => $this->text($row, 'label', 500),
                    'required' => $this->number($row, 'required', true),
                    'status' => $this->oneOf($row, 'status', ['pass', 'fail', 'error', 'skip']),
                    'duration_ms' => $this->number($row, 'duration_ms', true),
                    'expected_text' => $this->text($row, 'expected_text', 2000, true),
                    'actual_text' => $this->text($row, 'actual_text', 2000, true),
                    'feedback' => $this->text($row, 'feedback', 2000, true),
                ]);
            }
        }
    }

    /**
     * @param array<mixed> $data
     * @return list<array<mixed>>
     */
    private function rows(array $data, string $table): array
    {
        $rows = $data[$table] ?? null;
        if (!is_array($rows) || array_filter($rows, is_array(...)) !== $rows) {
            throw new RuntimeException("Export je poškozený: chybí seznam $table.");
        }

        return array_values($rows);
    }

    /**
     * @param array<mixed> $row
     * @return array{string, string}|null null for a lesson this course does not have
     */
    private function lesson(array $row): ?array
    {
        $key = [$this->slug($row, 'course_id'), $this->slug($row, 'lesson_id')];
        if ($this->run('SELECT 1 FROM lessons WHERE course_id = ? AND id = ?', $key)->fetchColumn() === false) {
            $this->unknown["$key[0]/$key[1]"] = true;

            return null;
        }

        return $key;
    }

    /** @return array<string, true> "course/lesson" that has a row in the table before the import */
    private function lessonsWith(string $table): array
    {
        $keys = $this->run(
            "SELECT course_id || '/' || lesson_id FROM $table WHERE profile_id = ?",
            [self::PROFILE],
        )->fetchAll(PDO::FETCH_COLUMN);

        return array_fill_keys(array_filter($keys, is_string(...)), true);
    }

    /** @param array<mixed> $row */
    private function text(array $row, string $column, int $max, bool $mayBeEmpty = false): string
    {
        $value = $row[$column] ?? null;
        if (!is_string($value) || ($value === '' && !$mayBeEmpty) || mb_strlen($value) > $max) {
            throw new RuntimeException("Export je poškozený: neplatná hodnota $column.");
        }

        return $value;
    }

    /** @param array<mixed> $row */
    private function optionalText(array $row, string $column, int $max): ?string
    {
        return ($row[$column] ?? null) === null ? null : $this->text($row, $column, $max, true);
    }

    /** @param array<mixed> $row */
    private function slug(array $row, string $column): string
    {
        $value = $this->text($row, $column, 100);
        if (preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/D', $value) !== 1) {
            throw new RuntimeException("Export je poškozený: neplatná hodnota $column.");
        }

        return $value;
    }

    /**
     * @param array<mixed> $row
     * @param list<string> $allowed
     */
    private function oneOf(array $row, string $column, array $allowed): string
    {
        $value = $this->text($row, $column, 20);
        if (!in_array($value, $allowed, true)) {
            throw new RuntimeException("Export je poškozený: neplatná hodnota $column.");
        }

        return $value;
    }

    /**
     * @param array<mixed> $row
     * @return ($required is true ? int : int|null)
     */
    private function number(array $row, string $column, bool $required = false): ?int
    {
        $value = $row[$column] ?? null;
        if ((!is_int($value) || $value < 0) && ($required || $value !== null)) {
            throw new RuntimeException("Export je poškozený: neplatná hodnota $column.");
        }

        return $value;
    }

    /**
     * @param array<mixed> $row
     * @return ($required is true ? string : string|null)
     */
    private function time(array $row, string $column, bool $required = false): ?string
    {
        $value = $row[$column] ?? null;
        if ((!is_string($value) || preg_match(self::TIME, $value) !== 1) && ($required || $value !== null)) {
            throw new RuntimeException("Export je poškozený: neplatný čas $column.");
        }

        return $value;
    }

    /**
     * The lesson page reads this back as question => chosen options.
     *
     * @param array<mixed> $row
     */
    private function answers(array $row): string
    {
        $json = $this->text($row, 'answers_json', 10_000);
        $answers = json_decode($json, true, 4);
        $valid = is_array($answers) && array_filter(
            $answers,
            static fn (mixed $chosen): bool => is_array($chosen) && array_filter($chosen, is_string(...)) === $chosen,
        ) === $answers;
        if (!$valid) {
            throw new RuntimeException('Export je poškozený: neplatná hodnota answers_json.');
        }

        return $json;
    }

    /**
     * @param array<string, int|string|null> $row column names come from this class only
     * @return int 0 when such a row is there already
     */
    private function insert(string $table, array $row): int
    {
        $columns = implode(', ', array_keys($row));
        $marks = implode(', ', array_fill(0, count($row), '?'));

        return $this->run(
            "INSERT INTO $table ($columns) VALUES ($marks) ON CONFLICT DO NOTHING",
            array_values($row),
        )->rowCount();
    }

    /** @param list<int|string|null> $params */
    private function run(string $sql, array $params): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement;
    }
}
