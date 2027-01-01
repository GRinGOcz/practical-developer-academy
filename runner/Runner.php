<?php

declare(strict_types=1);

namespace Pda\Runner;

use Closure;
use Pda\Infrastructure\SafePath;
use Pda\Learning\CourseLoader;
use Pda\Learning\LessonReader;
use Pda\Testing\Suite;
use RuntimeException;
use Throwable;

/**
 * Takes one job at a time. A job names a lesson and a workspace; what gets executed and which
 * files are read is decided from this computer's own copy of the course.
 */
final readonly class Runner
{
    public function __construct(
        private Api $api,
        private Sandbox $sandbox,
        private string $coursesDir,
        private string $workspaceDir,
        private string $temporaryDir,
    ) {
    }

    /** @return bool true when a job was processed */
    public function runOnce(): bool
    {
        $response = $this->api->post('claim');
        $job = $response !== null && $response[0] === 200 ? ($response[1]['job'] ?? null) : null;
        if (!is_array($job) || !is_string($job['runId'] ?? null) || !is_string($job['leaseToken'] ?? null)) {
            if ($response !== null && $response[0] === 403) {
                throw new RuntimeException('Aplikace odmítla token runneru. '
                    . 'Spusťte ./pda start (Windows: .\pda start).');
            }

            return false;
        }
        $identity = ['runId' => $job['runId'], 'leaseToken' => $job['leaseToken']];

        try {
            $report = $this->process($job, $identity);
        } catch (Throwable $exception) {
            // Whatever went wrong here is the environment's fault, not the student's.
            $report = ['outcome' => 'error', 'message' => $exception->getMessage(), 'cases' => []];
        }
        $this->api->post('result', $identity + $report);

        return true;
    }

    /**
     * @param array<mixed> $job
     * @param array{runId: string, leaseToken: string} $identity
     * @return array{outcome: string, message: string, cases: list<array<string, mixed>>, suiteDigest?: string}
     */
    private function process(array $job, array $identity): array
    {
        $runId = $identity['runId'];
        $courseId = $job['courseId'] ?? null;
        $lessonId = $job['lessonId'] ?? null;
        $workspace = $job['workspace'] ?? null;
        $slug = '/^[a-z0-9]+(-[a-z0-9]+)*$/D';
        if (
            preg_match('/^[0-9a-f]{32}$/D', $runId) !== 1
            || !is_string($courseId) || preg_match($slug, $courseId) !== 1
            || !is_string($lessonId) || preg_match($slug, $lessonId) !== 1
            || !is_string($workspace)
            || preg_match("#^$courseId/$lessonId(-\\d{1,2})?$#D", $workspace) !== 1
        ) {
            throw new RuntimeException('Neplatný úkol od aplikace.');
        }
        if (!in_array($job['profile'] ?? null, LessonReader::RUNNER_PROFILES, true)) {
            throw new RuntimeException('Tento runner umí jen profil php-basic.');
        }

        $courseRoot = realpath("{$this->coursesDir}/$courseId");
        if ($courseRoot === false) {
            throw new RuntimeException('Runner tento kurz nezná.');
        }
        $lessons = array_column((new CourseLoader())->load($courseRoot)->lessons, null, 'id');
        $directory = SafePath::resolve($courseRoot, $lessons[$lessonId]['contentPath'] ?? null);
        $content = $directory === null ? null : (new LessonReader())->read($directory, $lessonId);
        if (
            $content === null || $content->entrypoint === null
            || $content->contentVersion !== ($job['contentVersion'] ?? null)
            || $content->testSuiteVersion !== ($job['suiteVersion'] ?? null)
        ) {
            throw new RuntimeException('Runner a aplikace mají jinou verzi lekce. '
                . 'Spusťte: ./pda update (Windows: .\pda update)');
        }

        $workspaceRoot = realpath($this->workspaceDir);
        $source = $workspaceRoot === false ? null : SafePath::resolve($workspaceRoot, $workspace);
        if ($source === null || !is_dir($source)) {
            throw new RuntimeException('Pracovní složka neexistuje. Připravte ji v záložce Zadání.');
        }

        $runDir = "{$this->temporaryDir}/$runId";
        if (!mkdir($runDir, 0o700)) {
            throw new RuntimeException('Nelze vytvořit dočasný adresář.');
        }
        try {
            $hash = (new Snapshot())->copy($source, "$runDir/source");

            return ['suiteDigest' => Suite::digest($content->testCases)] + (new PhpBasicProfile($this->sandbox))->check(
                "$runDir/source",
                $content->entrypoint,
                $content->testCases,
                $this->heartbeat($identity, $hash),
            );
        } finally {
            Files::delete($runDir);
        }
    }

    /**
     * Keeps the lease alive about once a second and learns whether to stop.
     *
     * @param array{runId: string, leaseToken: string} $identity
     * @return Closure(): bool
     */
    private function heartbeat(array $identity, string $sourceHash): Closure
    {
        $last = 0.0;
        $cancel = false;
        $beat = function () use (&$last, &$cancel, $identity, $sourceHash): bool {
            if (microtime(true) - $last >= 1.0) {
                $last = microtime(true);
                $response = $this->api->post('heartbeat', $identity + ['sourceHash' => $sourceHash]);
                // A lost lease means the result would be refused: stop working on it.
                $cancel = $response !== null && ($response[0] === 409 || ($response[1]['cancel'] ?? false) === true);
            }

            return $cancel;
        };
        $beat();

        return $beat;
    }
}
