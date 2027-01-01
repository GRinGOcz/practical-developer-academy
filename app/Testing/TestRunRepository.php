<?php

declare(strict_types=1);

namespace Pda\Testing;

use PDO;
use PDOException;
use PDOStatement;
use Pda\Progress\ProgressRepository;

/**
 * Queue and history of checks. The clock is passed in, so expiry can be tested.
 *
 * @phpstan-type Run array{id: string, course_id: string, lesson_id: string, workspace_path: string,
 *     content_version: int, suite_version: int, runner_profile: string, status: string,
 *     cancel_requested: int, lease_token: ?string, source_hash: ?string, queued_at: int,
 *     finished_at: ?int, required_total: ?int, required_passed: ?int, summary: ?string}
 * @phpstan-type Result array{case_id: string, label: string, required: bool, status: string,
 *     duration_ms: int, expected: string, actual: string, feedback: string}
 */
final readonly class TestRunRepository
{
    private const PROFILE = ProgressRepository::DEFAULT_PROFILE_ID;
    public const LEASE_SECONDS = 60;
    private const QUEUE_SECONDS = 300;
    private const RUNNER_ALIVE_SECONDS = 15;

    public function __construct(private PDO $pdo)
    {
    }

    /** Returns the new run ID, or the ID of the run that is already waiting or running. */
    public function enqueue(
        string $courseId,
        string $lessonId,
        string $workspacePath,
        int $contentVersion,
        int $suiteVersion,
        string $profile,
        int $now,
    ): string {
        $this->expire($now);
        $id = bin2hex(random_bytes(16));
        try {
            $this->run(
                "INSERT INTO test_runs (id, profile_id, course_id, lesson_id, workspace_path, content_version,
                     suite_version, runner_profile, status, queued_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'queued', ?)",
                [$id, self::PROFILE, $courseId, $lessonId, $workspacePath, $contentVersion, $suiteVersion,
                    $profile, $now],
            );
        } catch (PDOException $exception) {
            $active = $this->run(
                "SELECT id FROM test_runs WHERE profile_id = ? AND course_id = ? AND lesson_id = ?
                     AND status IN ('queued', 'running')",
                [self::PROFILE, $courseId, $lessonId],
            )->fetchColumn();
            if (!is_string($active)) {
                throw $exception;
            }

            return $active;
        }

        return $id;
    }

    /**
     * Hands the oldest waiting run to the runner. A single statement, so it cannot be claimed twice.
     *
     * @return Run|null
     */
    public function claim(int $now): ?array
    {
        $this->expire($now);
        /** @var list<Run> $rows */
        $rows = $this->run(
            "UPDATE test_runs SET status = 'running', lease_token = ?, lease_expires_at = ?, started_at = ?
             WHERE status = 'queued' AND id =
                 (SELECT id FROM test_runs WHERE status = 'queued' ORDER BY queued_at, rowid LIMIT 1)
             RETURNING *",
            [bin2hex(random_bytes(16)), $now + self::LEASE_SECONDS, $now],
        )->fetchAll();

        return $rows[0] ?? null;
    }

    /** The run if this lease still owns it, otherwise null. */
    /** @return Run|null */
    public function leased(string $runId, string $leaseToken, int $now): ?array
    {
        $this->expire($now);
        $run = $this->find($runId);

        return $run !== null && $run['status'] === 'running' && $run['lease_token'] !== null
            && hash_equals($run['lease_token'], $leaseToken) ? $run : null;
    }

    public function extendLease(string $runId, ?string $sourceHash, int $now): void
    {
        $this->run(
            "UPDATE test_runs SET lease_expires_at = ?, source_hash = COALESCE(source_hash, ?)
             WHERE id = ? AND status = 'running'",
            [$now + self::LEASE_SECONDS, $sourceHash, $runId],
        );
    }

    /** A waiting run is cancelled at once; a running one when the runner next reports. */
    public function cancel(string $runId, int $now): void
    {
        $this->run(
            "UPDATE test_runs SET status = 'cancelled', finished_at = ?, summary = 'Zrušeno před spuštěním.'
             WHERE id = ? AND profile_id = ? AND status = 'queued'",
            [$now, $runId, self::PROFILE],
        );
        $this->run(
            "UPDATE test_runs SET cancel_requested = 1 WHERE id = ? AND profile_id = ? AND status = 'running'",
            [$runId, self::PROFILE],
        );
    }

    /**
     * A cancel requested while the report was being judged still wins: the condition is part of
     * the update, so no request can slip between reading the run and storing its result.
     *
     * @param list<Result> $results
     */
    public function finish(string $runId, string $status, string $summary, array $results, int $now): void
    {
        $required = array_filter($results, static fn (array $r): bool => $r['required']);
        $passed = array_filter($required, static fn (array $r): bool => $r['status'] === 'pass');

        $this->pdo->beginTransaction();
        $updated = $this->run(
            "UPDATE test_runs SET status = ?, summary = ?, finished_at = ?, required_total = ?,
                 required_passed = ?, lease_token = NULL
             WHERE id = ? AND status = 'running' AND (cancel_requested = 0 OR ? = 'cancelled')",
            [$status, $summary, $now, count($required), count($passed), $runId, $status],
        );
        // A run finishes once: a repeated report changes nothing.
        if ($updated->rowCount() === 1) {
            foreach ($results as $position => $result) {
                $this->run(
                    'INSERT INTO test_results (run_id, case_id, position, label, required, status, duration_ms,
                         expected_text, actual_text, feedback) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [$runId, $result['case_id'], $position, $result['label'], (int) $result['required'],
                        $result['status'], $result['duration_ms'], $result['expected'], $result['actual'],
                        $result['feedback']],
                );
            }
        } else {
            $this->run(
                "UPDATE test_runs SET status = 'cancelled', summary = 'Zrušeno.', finished_at = ?,
                     lease_token = NULL WHERE id = ? AND status = 'running' AND cancel_requested = 1",
                [$now, $runId],
            );
        }
        $this->pdo->commit();
    }

    /** @return Run|null */
    public function find(string $runId): ?array
    {
        /** @var list<Run> $rows */
        $rows = $this->run('SELECT * FROM test_runs WHERE id = ? AND profile_id = ?', [$runId, self::PROFILE])
            ->fetchAll();

        return $rows[0] ?? null;
    }

    /**
     * Newest first; of one lesson, or of all.
     *
     * @return list<Run>
     */
    public function history(?string $courseId, ?string $lessonId, int $limit, int $now, int $offset = 0): array
    {
        $this->expire($now);
        $where = 'profile_id = ?';
        $params = [self::PROFILE];
        if ($courseId !== null && $lessonId !== null) {
            $where .= ' AND course_id = ? AND lesson_id = ?';
            array_push($params, $courseId, $lessonId);
        }
        /** @var list<Run> $rows */
        $rows = $this->run(
            "SELECT * FROM test_runs WHERE $where ORDER BY queued_at DESC, rowid DESC LIMIT $limit OFFSET $offset",
            $params,
        )->fetchAll();

        return $rows;
    }

    /** @return list<array{label: string, required: int, status: string, expected_text: string,
     *     actual_text: string, feedback: string}> */
    public function results(string $runId): array
    {
        /** @var list<array{label: string, required: int, status: string, expected_text: string,
         *     actual_text: string, feedback: string}> $rows */
        $rows = $this->run(
            'SELECT label, required, status, expected_text, actual_text, feedback FROM test_results
             WHERE run_id = ? ORDER BY position',
            [$runId],
        )->fetchAll();

        return $rows;
    }

    public function hasPassed(string $courseId, string $lessonId, int $contentVersion, int $suiteVersion): bool
    {
        return $this->run(
            "SELECT 1 FROM test_runs WHERE profile_id = ? AND course_id = ? AND lesson_id = ?
                 AND content_version = ? AND suite_version = ? AND status = 'passed'",
            [self::PROFILE, $courseId, $lessonId, $contentVersion, $suiteVersion],
        )->fetchColumn() !== false;
    }

    public function seenRunner(int $now): void
    {
        $this->run(
            'INSERT INTO runner_state (id, last_seen_at) VALUES (1, ?)
             ON CONFLICT (id) DO UPDATE SET last_seen_at = excluded.last_seen_at',
            [$now],
        );
    }

    public function isRunnerAlive(int $now): bool
    {
        $seen = $this->run('SELECT last_seen_at FROM runner_state WHERE id = 1', [])->fetchColumn();

        return is_int($seen) && $now - $seen <= self::RUNNER_ALIVE_SECONDS;
    }

    /** Runs nobody will finish end as infrastructure errors, never as the student's failure. */
    private function expire(int $now): void
    {
        $this->run(
            "UPDATE test_runs SET status = 'error', finished_at = ?, lease_token = NULL,
                 summary = 'Runner během kontroly přestal odpovídat. Zkuste to znovu.'
             WHERE status = 'running' AND lease_expires_at < ?",
            [$now, $now],
        );
        $this->run(
            "UPDATE test_runs SET status = 'error', finished_at = ?,
                 summary = 'Kontrolu si nikdo nepřevzal. Spusťte runner: ./pda start (Windows: .\pda start)'
             WHERE status = 'queued' AND queued_at < ?",
            [$now, $now - self::QUEUE_SECONDS],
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
