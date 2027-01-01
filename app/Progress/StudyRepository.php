<?php

declare(strict_types=1);

namespace Pda\Progress;

use PDO;
use PDOStatement;

/**
 * Stored study activity of the single local profile.
 *
 * @phpstan-type Progress array{state: string, reading_version: ?int, completed_content_version: ?int,
 *     completed_test_suite_version: ?int}
 */
final readonly class StudyRepository
{
    private const PROFILE = ProgressRepository::DEFAULT_PROFILE_ID;

    public function __construct(private PDO $pdo)
    {
    }

    /** @return Progress */
    public function progress(string $courseId, string $lessonId): array
    {
        /** @var list<Progress> $rows */
        $rows = $this->run(
            'SELECT state, reading_version, completed_content_version, completed_test_suite_version
             FROM lesson_progress WHERE profile_id = ? AND course_id = ? AND lesson_id = ?',
            [self::PROFILE, $courseId, $lessonId],
        )->fetchAll();

        return $rows[0] ?? [
            'state' => 'not_started', 'reading_version' => null, 'completed_content_version' => null,
            'completed_test_suite_version' => null,
        ];
    }

    /** Records activity: an untouched or skipped lesson becomes "in progress". */
    public function touch(string $courseId, string $lessonId): void
    {
        $now = gmdate('c');
        $this->run(
            "INSERT INTO lesson_progress (profile_id, course_id, lesson_id, state, started_at, last_opened_at)
             VALUES (?, ?, ?, 'in_progress', ?, ?)
             ON CONFLICT (profile_id, course_id, lesson_id) DO UPDATE SET
                 state = CASE WHEN state = 'completed' THEN state ELSE 'in_progress' END,
                 skipped_at = NULL,
                 started_at = COALESCE(started_at, excluded.started_at),
                 last_opened_at = excluded.last_opened_at",
            [self::PROFILE, $courseId, $lessonId, $now, $now],
        );
    }

    /** Reading an unfinished lesson makes it the one to continue with; it creates no progress. */
    public function opened(string $courseId, string $lessonId): void
    {
        $this->update('last_opened_at = ?', [gmdate('c')], $courseId, $lessonId);
    }

    public function markRead(string $courseId, string $lessonId, int $version): void
    {
        $this->touch($courseId, $lessonId);
        $this->update('reading_done_at = ?, reading_version = ?', [gmdate('c'), $version], $courseId, $lessonId);
    }

    /** A completed lesson keeps its state; skipping never counts as completion. */
    public function skip(string $courseId, string $lessonId): void
    {
        $this->run(
            "INSERT INTO lesson_progress (profile_id, course_id, lesson_id, state, skipped_at)
             VALUES (?, ?, ?, 'skipped', ?)
             ON CONFLICT (profile_id, course_id, lesson_id) DO UPDATE SET
                 state = 'skipped', skipped_at = excluded.skipped_at
             WHERE state <> 'completed'",
            [self::PROFILE, $courseId, $lessonId, gmdate('c')],
        );
    }

    public function complete(string $courseId, string $lessonId, int $version, ?int $suiteVersion): void
    {
        $this->touch($courseId, $lessonId);
        $this->update(
            "state = 'completed', completed_at = ?, completed_content_version = ?, completed_test_suite_version = ?",
            [gmdate('c'), $version, $suiteVersion],
            $courseId,
            $lessonId,
        );
    }

    public function environment(): ?string
    {
        $statement = $this->pdo->prepare('SELECT environment_id FROM profiles WHERE id = 1');
        $statement->execute();
        $value = $statement->fetchColumn();

        return is_string($value) ? $value : null;
    }

    public function setEnvironment(string $environmentId): void
    {
        $this->pdo->prepare('UPDATE profiles SET environment_id = ? WHERE id = 1')->execute([$environmentId]);
    }

    /** @return array{course_id: string, lesson_id: string}|null the most recently used unfinished lesson */
    public function lastOpened(): ?array
    {
        /** @var list<array{course_id: string, lesson_id: string}> $rows */
        $rows = $this->run(
            "SELECT p.course_id, p.lesson_id FROM lesson_progress p
             JOIN lessons l ON l.course_id = p.course_id AND l.id = p.lesson_id AND l.status = 'ready'
             WHERE p.profile_id = ? AND p.state = 'in_progress' ORDER BY p.last_opened_at DESC LIMIT 1",
            [self::PROFILE],
        )->fetchAll();

        return $rows[0] ?? null;
    }

    /**
     * With nothing unfinished: the first ready lesson after the last completed one that has been
     * neither completed nor skipped.
     *
     * @return array{course_id: string, lesson_id: string}|null
     */
    public function nextUp(): ?array
    {
        /** @var list<array{course_id: string, lesson_id: string}> $rows */
        $rows = $this->run(
            "SELECT l.course_id, l.id AS lesson_id FROM lessons l
             JOIN (SELECT done.course_id, done.display_order FROM lesson_progress p
                   JOIN lessons done ON done.course_id = p.course_id AND done.id = p.lesson_id
                   WHERE p.profile_id = ? AND p.state = 'completed'
                   ORDER BY p.completed_at DESC, done.display_order DESC LIMIT 1) last
               ON last.course_id = l.course_id AND l.display_order > last.display_order
             LEFT JOIN lesson_progress p
               ON p.profile_id = ? AND p.course_id = l.course_id AND p.lesson_id = l.id
             WHERE l.status = 'ready' AND COALESCE(p.state, 'not_started') NOT IN ('completed', 'skipped')
             ORDER BY l.display_order LIMIT 1",
            [self::PROFILE, self::PROFILE],
        )->fetchAll();

        return $rows[0] ?? null;
    }

    /** @param array<string, list<string>> $answers */
    public function saveQuizAttempt(
        string $courseId,
        string $lessonId,
        int $version,
        int $score,
        int $maxScore,
        array $answers,
    ): void {
        $this->touch($courseId, $lessonId);
        $this->run(
            'INSERT INTO quiz_attempts (profile_id, course_id, lesson_id, quiz_version, score, max_score,
                 passed, answers_json, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                self::PROFILE, $courseId, $lessonId, $version, $score, $maxScore, (int) ($score === $maxScore),
                json_encode($answers, JSON_THROW_ON_ERROR), gmdate('c'),
            ],
        );
    }

    /** @return array{score: int, max_score: int, passed: bool, answers: array<string, list<string>>}|null */
    public function lastQuizAttempt(string $courseId, string $lessonId, int $version): ?array
    {
        /** @var list<array{score: int, max_score: int, answers_json: string}> $rows */
        $rows = $this->run(
            'SELECT score, max_score, answers_json FROM quiz_attempts
             WHERE profile_id = ? AND course_id = ? AND lesson_id = ? AND quiz_version = ?
             ORDER BY id DESC LIMIT 1',
            [self::PROFILE, $courseId, $lessonId, $version],
        )->fetchAll();
        if ($rows === []) {
            return null;
        }
        /** @var array<string, list<string>> $answers */
        $answers = json_decode($rows[0]['answers_json'], true, 8, JSON_THROW_ON_ERROR);

        return [
            'score' => $rows[0]['score'],
            'max_score' => $rows[0]['max_score'],
            'passed' => $rows[0]['score'] === $rows[0]['max_score'],
            'answers' => $answers,
        ];
    }

    public function hasPassedQuiz(string $courseId, string $lessonId, int $version): bool
    {
        return $this->run(
            'SELECT 1 FROM quiz_attempts
             WHERE profile_id = ? AND course_id = ? AND lesson_id = ? AND quiz_version = ? AND passed = 1',
            [self::PROFILE, $courseId, $lessonId, $version],
        )->fetchColumn() !== false;
    }

    /** @param list<string> $itemIds the items that are checked now */
    public function saveChecklist(string $courseId, string $lessonId, int $version, array $itemIds): void
    {
        $this->touch($courseId, $lessonId);
        $this->pdo->beginTransaction();
        $this->run(
            'DELETE FROM checklist_progress WHERE profile_id = ? AND course_id = ? AND lesson_id = ?',
            [self::PROFILE, $courseId, $lessonId],
        );
        foreach ($itemIds as $itemId) {
            $this->run(
                'INSERT INTO checklist_progress (profile_id, course_id, lesson_id, item_id, checked_at,
                     content_version) VALUES (?, ?, ?, ?, ?, ?)',
                [self::PROFILE, $courseId, $lessonId, $itemId, gmdate('c'), $version],
            );
        }
        $this->pdo->commit();
    }

    /** @return list<string> */
    public function checkedItems(string $courseId, string $lessonId, int $version): array
    {
        /** @var list<string> $ids */
        $ids = $this->run(
            'SELECT item_id FROM checklist_progress
             WHERE profile_id = ? AND course_id = ? AND lesson_id = ? AND content_version = ?',
            [self::PROFILE, $courseId, $lessonId, $version],
        )->fetchAll(PDO::FETCH_COLUMN);

        return $ids;
    }

    public function revealHint(string $courseId, string $lessonId, string $hintId): void
    {
        $this->touch($courseId, $lessonId);
        $this->run(
            'INSERT OR IGNORE INTO hint_progress (profile_id, course_id, lesson_id, hint_id, revealed_at)
             VALUES (?, ?, ?, ?, ?)',
            [self::PROFILE, $courseId, $lessonId, $hintId, gmdate('c')],
        );
    }

    /** @return list<string> */
    public function revealedHints(string $courseId, string $lessonId): array
    {
        /** @var list<string> $ids */
        $ids = $this->run(
            'SELECT hint_id FROM hint_progress WHERE profile_id = ? AND course_id = ? AND lesson_id = ?',
            [self::PROFILE, $courseId, $lessonId],
        )->fetchAll(PDO::FETCH_COLUMN);

        return $ids;
    }

    /** @param list<int|string|null> $values */
    private function update(string $assignments, array $values, string $courseId, string $lessonId): void
    {
        $this->run(
            "UPDATE lesson_progress SET $assignments WHERE profile_id = ? AND course_id = ? AND lesson_id = ?",
            [...$values, self::PROFILE, $courseId, $lessonId],
        );
    }

    /** @param list<int|string|null> $params */
    private function run(string $sql, array $params): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement;
    }
}
