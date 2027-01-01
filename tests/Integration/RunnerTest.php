<?php

declare(strict_types=1);

namespace Pda\Tests\Integration;

use Closure;
use Pda\Http\Request;
use Pda\Infrastructure\Database;
use Pda\Runner\Execution;
use Pda\Runner\PhpBasicProfile;
use Pda\Runner\Runner;
use Pda\Runner\Sandbox;
use Pda\Runner\SandboxFailure;
use Pda\Runner\Snapshot;
use Pda\Testing\TestRunRepository;
use Pda\Tests\LessonApp;
use Pda\Tests\Support\KernelApi;
use Pda\Tests\Support\LocalSandbox;
use Pda\Tests\Support\PassingPage;
use Pda\Tests\Support\StubSandbox;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** The queue, the runner and the judging of the pilot lesson, end to end without Docker. */
final class RunnerTest extends TestCase
{
    use LessonApp;

    private function file(): string
    {
        return $this->config->workspaceDir . '/web-development/web-001/index.php';
    }

    private function runs(): TestRunRepository
    {
        return new TestRunRepository(Database::open($this->config->databasePath));
    }

    private function runner(Sandbox $sandbox, ?string $token = null): Runner
    {
        if (!is_dir($this->tmp . '/runs')) {
            mkdir($this->tmp . '/runs');
        }

        return new Runner(
            new KernelApi($this->kernel(), $token ?? self::TOKEN),
            $sandbox,
            dirname(__DIR__, 2) . '/courses',
            $this->config->workspaceDir,
            $this->tmp . '/runs',
        );
    }

    /** Prepares the workspace, optionally replaces the solution, and requests a check. */
    private function request(?string $code = null): string
    {
        $this->post('workspace');
        if ($code !== null) {
            file_put_contents($this->file(), $code);
        }
        $this->runs()->seenRunner(time());
        self::assertStringContainsString('notice=queued', $this->post('test')->headers['Location']);

        return $this->runs()->history(null, null, 1, time())[0]['id'];
    }

    private function runState(string $runId): string
    {
        return $this->runs()->find($runId)['status'] ?? 'missing';
    }

    /** @return array<string, string> label => status */
    private function caseStatuses(string $runId): array
    {
        return array_column($this->runs()->results($runId), 'status', 'label');
    }

    public function testStarterFailsAndCorrectSolutionPasses(): void
    {
        $starter = $this->request();
        self::assertTrue($this->runner(new LocalSandbox())->runOnce());
        self::assertSame('failed', $this->runState($starter));
        self::assertSame('pass', $this->caseStatuses($starter)['Soubor nemá syntaktickou chybu']);

        $solved = $this->request(PassingPage::CODE);
        $this->runner(new LocalSandbox())->runOnce();

        self::assertSame('passed', $this->runState($solved), (string) print_r($this->runs()->find($solved), true));
        self::assertSame(PassingPage::CODE, file_get_contents($this->file()), 'The check must not change the work.');
        self::assertSame([], glob($this->tmp . '/runs/*'), 'The snapshot is removed.');
        self::assertStringContainsString('sha256:', (string) ($this->runs()->find($solved)['source_hash'] ?? ''));
        self::assertStringContainsString('✓ Prošlo', $this->get('tests'));
    }

    public function testHardCodedTextAndMissingEscapingFail(): void
    {
        $hardCoded = str_replace(
            '<h1 id="company-name"><?= htmlspecialchars($companyName) ?></h1>',
            '<h1 id="company-name">Alfa &amp; Beta</h1>',
            PassingPage::CODE,
        );
        $run = $this->request($hardCoded);
        $this->runner(new LocalSandbox())->runOnce();
        $label = 'Název firmy pochází z proměnné $companyName a je escapovaný';
        self::assertSame('fail', $this->caseStatuses($run)[$label]);

        $unescaped = str_replace('htmlspecialchars($companyAddress)', '$companyAddress', PassingPage::CODE);
        $run = $this->request($unescaped);
        $this->runner(new LocalSandbox())->runOnce();
        self::assertSame('failed', $this->runState($run));
        $label = 'Adresa pochází z proměnné $companyAddress a je escapovaná';
        self::assertSame('fail', $this->caseStatuses($run)[$label]);

        $shown = $this->get('tests');
        self::assertMatchesRegularExpression('#Očekáváno: <code>[^<]+</code>#', $shown);
        self::assertMatchesRegularExpression('#Skutečnost: <code>[^<]+</code>#', $shown);
        self::assertDoesNotMatchRegularExpression('#<code></code>#', $shown);
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function titles(): iterable
    {
        $title = '<title><?= htmlspecialchars($companyName) ?></title>';
        yield 'typed in' => [$title, '<title>Alfa &amp; Beta</title>', 'fail'];
        yield 'not escaped' => [$title, '<title><?= $companyName ?></title>', 'fail'];
        yield 'heading in strong' => [
            '<h1 id="company-name"><?= htmlspecialchars($companyName) ?></h1>',
            '<h1 id="company-name"><strong><?= htmlspecialchars($companyName) ?></strong></h1>',
            'pass',
        ];
    }

    #[DataProvider('titles')]
    public function testTitleAndHeadingFollowTheVariable(string $search, string $replacement, string $expected): void
    {
        $run = $this->request(str_replace($search, $replacement, PassingPage::CODE));
        $this->runner(new LocalSandbox())->runOnce();

        self::assertSame($expected === 'pass' ? 'passed' : 'failed', $this->runState($run));
    }

    public function testSyntaxErrorSkipsTheRest(): void
    {
        $run = $this->request('<?php $a = ');
        $this->runner(new LocalSandbox())->runOnce();

        $statuses = array_values($this->caseStatuses($run));
        self::assertSame('failed', $this->runState($run));
        self::assertSame('fail', $statuses[0]);
        self::assertSame(['skip'], array_values(array_unique(array_slice($statuses, 1))));
    }

    public function testEndlessRunIsATimeoutNotAPass(): void
    {
        $run = $this->request(PassingPage::CODE);
        $this->runner(new StubSandbox(fn (): Execution => new Execution(timedOut: true)))->runOnce();

        self::assertSame('timeout', $this->runState($run));
    }

    public function testBrokenEnvironmentIsAnErrorNotAFailure(): void
    {
        $run = $this->request(PassingPage::CODE);
        $this->runner(new StubSandbox(function (): Execution {
            throw new SandboxFailure('Docker neběží.');
        }))->runOnce();

        self::assertSame('error', $this->runState($run));
        self::assertSame([], $this->runs()->results($run));
    }

    public function testRunningCheckCanBeCancelled(): void
    {
        $run = $this->request(PassingPage::CODE);
        $sandbox = new StubSandbox(function (array $arguments, Closure $isCancelled): Execution {
            $this->post('test-cancel');
            usleep(1_100_000);

            return new Execution(cancelled: $isCancelled());
        });
        $this->runner($sandbox)->runOnce();

        self::assertSame('cancelled', $this->runState($run));
    }

    public function testCancelThatRacesAResultWins(): void
    {
        $run = $this->request();
        self::assertNotNull($this->runs()->claim(time()));
        $this->runs()->cancel($run, time());
        $this->runs()->finish($run, 'passed', 'Vše prošlo.', [], time());

        self::assertSame('cancelled', $this->runState($run));
    }

    public function testReportJudgedByOtherChecksIsRefused(): void
    {
        $run = $this->request();
        $job = $this->runs()->claim(time());
        self::assertNotNull($job);
        $report = [
            'runId' => $run, 'leaseToken' => $job['lease_token'], 'outcome' => 'checked',
            'suiteDigest' => str_repeat('0', 64), 'cases' => [],
        ];

        self::assertSame(422, (new KernelApi($this->kernel(), self::TOKEN))->post('result', $report)[0] ?? 0);
        self::assertSame('error', $this->runState($run));
    }

    public function testWaitingCheckIsCancelledAtOnceAndNotHandedOut(): void
    {
        $run = $this->request();
        $this->post('test-cancel');

        self::assertSame('cancelled', $this->runState($run));
        self::assertFalse($this->runner(new LocalSandbox())->runOnce());
    }

    public function testOneActiveRunPerLessonClaimedOnce(): void
    {
        $first = $this->request();
        $this->post('test');
        self::assertCount(1, $this->runs()->history(null, null, 10, time()));

        $claimed = $this->runs()->claim(time());
        self::assertSame($first, $claimed['id'] ?? null);
        self::assertNull($this->runs()->claim(time()));
    }

    public function testAbandonedRunsEndAsErrors(): void
    {
        $running = $this->request();
        $this->runs()->claim(time());
        $this->runs()->history(null, null, 1, time() + TestRunRepository::LEASE_SECONDS + 1);
        self::assertSame('error', $this->runState($running));

        $waiting = $this->request();
        $this->runs()->history(null, null, 1, time() + 301);
        self::assertSame('error', $this->runState($waiting));
    }

    public function testNothingIsQueuedWithoutARunner(): void
    {
        $this->post('workspace');

        self::assertStringContainsString('notice=no-runner', $this->post('test')->headers['Location']);
        self::assertSame([], $this->runs()->history(null, null, 10, time()));
        self::assertStringContainsString('Runner není spuštěný', $this->get('tests'));
    }

    public function testLinkInWorkspaceIsRefused(): void
    {
        $this->post('workspace');
        $this->writeFile('secret.txt', 'private');
        if (!@symlink($this->tmp . '/secret.txt', dirname($this->file()) . '/link.txt')) {
            self::markTestSkipped('This system does not allow creating symlinks.');
        }
        $run = $this->request();
        $this->runner(new LocalSandbox())->runOnce();

        self::assertSame('error', $this->runState($run));
        self::assertStringContainsString('odkaz', (string) ($this->runs()->find($run)['summary'] ?? ''));
    }

    /** On Windows the runner's own temporary directory mixes both kinds of slashes. */
    public function testSnapshotAcceptsASourcePathThatIsNotCanonical(): void
    {
        $this->writeFile('source/sub/a.php', '<?php');

        (new Snapshot())->copy($this->tmp . '/./source', $this->tmp . '/copy');

        self::assertFileExists($this->tmp . '/copy/sub/a.php');
    }

    public function testBackslashInAFileNameIsNotASeparator(): void
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            self::markTestSkipped('Windows does not allow a backslash in a file name.');
        }
        $this->writeFile('source/..\\..\\escaped.txt', 'outside');
        $this->writeFile('source/images\\logo.png', 'logo');
        mkdir($this->tmp . '/runs');

        (new Snapshot())->copy($this->tmp . '/source', $this->tmp . '/runs/copy');

        self::assertFileExists($this->tmp . '/runs/copy/..\\..\\escaped.txt');
        self::assertFileExists($this->tmp . '/runs/copy/images\\logo.png');
        self::assertFileDoesNotExist($this->tmp . '/escaped.txt');
    }

    /** @return iterable<string, array{Closure(string): void}> */
    public static function oversizedWorkspaces(): iterable
    {
        yield 'too many bytes in two files' => [static function (string $dir): void {
            $half = str_repeat('x', intdiv(Snapshot::MAX_BYTES, 2) + 1);
            file_put_contents("$dir/a", $half);
            file_put_contents("$dir/b", $half);
        }];
        yield 'too many empty folders' => [static function (string $dir): void {
            for ($i = 0; $i <= Snapshot::MAX_FILES; $i++) {
                mkdir("$dir/$i");
            }
        }];
        yield 'too deep' => [static function (string $dir): void {
            mkdir($dir . str_repeat('/d', Snapshot::MAX_DEPTH + 1), recursive: true);
        }];
    }

    /** @param Closure(string): void $fill */
    #[DataProvider('oversizedWorkspaces')]
    public function testSnapshotRefusesAnOversizedWorkspace(Closure $fill): void
    {
        mkdir($this->tmp . '/source');
        $fill($this->tmp . '/source');

        $this->expectExceptionMessage('příliš velká');

        (new Snapshot())->copy($this->tmp . '/source', $this->tmp . '/copy');
    }

    public function testAWholeCheckHasATimeLimit(): void
    {
        $this->writeFile('source/index.php', '<?php');

        $lint = ['id' => 'syntax', 'label' => 'Syntaxe', 'required' => true, 'check' => 'lint'];
        $report = (new PhpBasicProfile(new LocalSandbox(), maxSeconds: -1.0))->check(
            $this->tmp . '/source',
            'index.php',
            [$lint + ['params' => [], 'feedback' => '']],
            static fn (): bool => false,
        );

        self::assertSame('timeout', $report['outcome']);
    }

    public function testInternalApiNeedsTheTokenAndRefusesBrowsers(): void
    {
        $claim = fn (?string $token, ?string $origin = null): int => $this->kernel()->handle(new Request(
            'POST',
            '/internal/runner/claim',
            '127.0.0.1',
            origin: $origin,
            runnerToken: $token,
        ))->status;

        self::assertSame(200, $claim(self::TOKEN));
        self::assertSame(403, $claim(null));
        self::assertSame(403, $claim(str_repeat('a', 43)));
        self::assertSame(403, $claim(self::TOKEN, 'http://127.0.0.1'));
        self::assertSame(421, $this->kernel()->handle(new Request(
            'POST',
            '/internal/runner/claim',
            'evil.example',
            runnerToken: self::TOKEN,
        ))->status);
    }

    public function testInvalidOrForeignReportsAreNotAccepted(): void
    {
        $run = $this->request();
        $job = $this->runs()->claim(time());
        self::assertNotNull($job);
        $api = new KernelApi($this->kernel(), self::TOKEN);
        $lease = ['runId' => $run, 'leaseToken' => $job['lease_token']];

        $foreign = ['leaseToken' => str_repeat('0', 32), 'outcome' => 'checked'] + $lease;
        self::assertSame(409, $api->post('result', $foreign)[0] ?? 0);
        self::assertSame('running', $this->runState($run));

        $invented = $lease + ['outcome' => 'checked', 'cases' => [['id' => 'made-up', 'status' => 'pass']]];
        self::assertSame(422, $api->post('result', $invented)[0] ?? 0);
        self::assertSame('error', $this->runState($run));
        // A finished run cannot be reported again.
        self::assertSame(409, $api->post('result', $lease + ['outcome' => 'error'])[0] ?? 0);
    }
}
