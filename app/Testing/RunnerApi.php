<?php

declare(strict_types=1);

namespace Pda\Testing;

use JsonException;
use Pda\Http\Request;
use Pda\Http\Response;
use Pda\Infrastructure\SafePath;
use Pda\Learning\LessonCatalog;
use Pda\Learning\LessonReader;

/**
 * The only door for the host runner. It accepts no commands and no paths: the runner asks for
 * work and reports results, and the application judges whether the report is acceptable.
 *
 * @phpstan-import-type Run from TestRunRepository
 */
final readonly class RunnerApi
{
    private const MAX_BODY = 512 * 1024;
    private const MAX_TEXT = 2000;

    public function __construct(
        private TestRunRepository $runs,
        private LessonCatalog $catalog,
        private LessonReader $reader,
        private string $coursesDir,
        private ?string $token,
    ) {
    }

    public function handle(Request $request, int $now): Response
    {
        if ($this->token === null || $request->method !== 'POST') {
            return $this->json(404, ['error' => 'not-found']);
        }
        // A browser always sends Origin with a cross-site POST; the runner never does.
        if ($request->origin !== null || !hash_equals($this->token, (string) $request->runnerToken)) {
            return $this->json(403, ['error' => 'forbidden']);
        }
        if (strlen($request->body) > self::MAX_BODY) {
            return $this->json(413, ['error' => 'too-large']);
        }
        try {
            $body = $request->body === '' ? [] : json_decode($request->body, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $body = null;
        }
        if (!is_array($body)) {
            return $this->json(400, ['error' => 'invalid-json']);
        }

        return match ($request->path) {
            '/internal/runner/claim' => $this->claim($now),
            '/internal/runner/heartbeat' => $this->heartbeat($body, $now),
            '/internal/runner/result' => $this->result($body, $now),
            default => $this->json(404, ['error' => 'not-found']),
        };
    }

    private function claim(int $now): Response
    {
        $this->runs->seenRunner($now);
        $run = $this->runs->claim($now);

        return $this->json(200, ['job' => $run === null ? null : [
            'runId' => $run['id'],
            'leaseToken' => $run['lease_token'],
            'courseId' => $run['course_id'],
            'lessonId' => $run['lesson_id'],
            'workspace' => $run['workspace_path'],
            'profile' => $run['runner_profile'],
            'contentVersion' => $run['content_version'],
            'suiteVersion' => $run['suite_version'],
        ]]);
    }

    /** @param array<mixed> $body */
    private function heartbeat(array $body, int $now): Response
    {
        $this->runs->seenRunner($now);
        $run = $this->leasedRun($body, $now);
        if ($run === null) {
            return $this->json(409, ['error' => 'lease-lost']);
        }
        $hash = $body['sourceHash'] ?? null;
        $valid = is_string($hash) && preg_match('/^sha256:[0-9a-f]{64}$/D', $hash) === 1;
        $this->runs->extendLease($run['id'], $valid ? $hash : null, $now);

        return $this->json(200, ['cancel' => $run['cancel_requested'] === 1]);
    }

    /** @param array<mixed> $body */
    private function result(array $body, int $now): Response
    {
        $run = $this->leasedRun($body, $now);
        if ($run === null) {
            return $this->json(409, ['error' => 'lease-lost']);
        }
        $outcome = $body['outcome'] ?? null;
        $message = $this->clip($body['message'] ?? '');

        if ($run['cancel_requested'] === 1 || $outcome === 'cancelled') {
            $this->runs->finish($run['id'], 'cancelled', 'Zrušeno.', [], $now);
        } elseif ($outcome === 'error') {
            $this->runs->finish($run['id'], 'error', $message, [], $now);
        } elseif ($outcome === 'checked' || $outcome === 'timeout') {
            $results = $this->validResults($run, $body['suiteDigest'] ?? null, $body['cases'] ?? null);
            if ($results === null) {
                $this->runs->finish($run['id'], 'error', 'Runner poslal neplatnou zprávu o kontrole. '
                    . 'Spusťte: ./pda update (Windows: .\pda update)', [], $now);

                return $this->json(422, ['error' => 'invalid-report']);
            }
            // The application, not the runner, decides whether the lesson's checks passed.
            $failed = array_filter($results, static fn (array $r): bool => $r['required'] && $r['status'] !== 'pass');
            [$status, $summary] = match (true) {
                $outcome === 'timeout' => ['timeout', $message],
                in_array('error', array_column($results, 'status'), true) => ['error', $message],
                $failed === [] => ['passed', 'Všechny povinné kontroly prošly.'],
                default => ['failed', 'Některé povinné kontroly neprošly.'],
            };
            $this->runs->finish($run['id'], $status, $summary, $results, $now);
        } else {
            return $this->json(400, ['error' => 'unknown-outcome']);
        }

        return $this->json(200, ['ok' => true]);
    }

    /**
     * @param array<mixed> $body
     * @return Run|null
     */
    private function leasedRun(array $body, int $now): ?array
    {
        $id = $body['runId'] ?? null;
        $lease = $body['leaseToken'] ?? null;

        return is_string($id) && is_string($lease) ? $this->runs->leased($id, $lease, $now) : null;
    }

    /**
     * Exactly the cases of the suite, each once. Labels and "required" come from the application's
     * copy of the suite, never from the report.
     *
     * @param array{course_id: string, lesson_id: string, content_version: int, suite_version: int} $run
     * @return list<array{case_id: string, label: string, required: bool, status: string, duration_ms: int,
     *     expected: string, actual: string, feedback: string}>|null
     */
    private function validResults(array $run, mixed $digest, mixed $reported): ?array
    {
        $lesson = $this->catalog->lesson($run['course_id'], $run['lesson_id']);
        $root = realpath($this->coursesDir . '/' . $run['course_id']);
        $directory = $root === false || $lesson === null ? null : SafePath::resolve($root, $lesson['content_path']);
        if ($directory === null || !is_array($reported)) {
            return null;
        }
        $content = $this->reader->read($directory, $run['lesson_id']);
        if (
            $content->contentVersion !== $run['content_version']
            || $content->testSuiteVersion !== $run['suite_version']
            || $digest !== Suite::digest($content->testCases)
            || count($reported) !== count($content->testCases)
        ) {
            return null;
        }

        $byId = array_column(array_filter($reported, is_array(...)), null, 'id');
        $results = [];
        foreach ($content->testCases as $case) {
            $item = $byId[$case['id']] ?? null;
            $status = $item['status'] ?? null;
            $duration = $item['durationMs'] ?? null;
            if (!in_array($status, ['pass', 'fail', 'error', 'skip'], true) || !is_int($duration) || $duration < 0) {
                return null;
            }
            $results[] = [
                'case_id' => $case['id'],
                'label' => $case['label'],
                'required' => $case['required'],
                'status' => $status,
                'duration_ms' => $duration,
                'expected' => $this->clip($item['expected'] ?? ''),
                'actual' => $this->clip($item['actual'] ?? ''),
                'feedback' => $status === 'fail' ? $case['feedback'] : '',
            ];
        }

        return $results;
    }

    private function clip(mixed $text): string
    {
        return is_string($text) ? mb_substr(mb_scrub($text), 0, self::MAX_TEXT) : '';
    }

    /** @param array<string, mixed> $data */
    private function json(int $status, array $data): Response
    {
        return new Response($status, json_encode($data, JSON_THROW_ON_ERROR), [
            'Content-Type' => 'application/json',
            'Cache-Control' => 'no-store',
        ]);
    }
}
