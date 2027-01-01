<?php

declare(strict_types=1);

namespace Pda\Tests\Integration;

use Pda\Http\Request;
use Pda\Progress\StudyRepository;
use Pda\Testing\TestRunRepository;
use Pda\Workspace\WorkspaceService;
use Pda\Infrastructure\Database;
use Pda\Tests\LessonApp;
use PHPUnit\Framework\TestCase;

/** The pilot lesson from first visit to completion, through the HTTP layer. */
final class StudyFlowTest extends TestCase
{
    use LessonApp;

    /** @return array<string, list<string>> */
    private function correctAnswers(): array
    {
        return [
            'where-runs' => ['server'],
            'assignment' => ['store'],
            'escaping' => ['xss', 'layout'],
        ];
    }

    public function testReadingThePageDoesNotStartTheLesson(): void
    {
        $this->get('theory');

        self::assertStringNotContainsString('Rozpracováno', $this->get('theory'));
    }

    public function testLessonCompletesOnlyWhenEveryRequiredPartIsMet(): void
    {
        self::assertStringContainsString('notice=incomplete', $this->post('complete')->headers['Location']);
        $this->post('reading');
        $this->post('quiz', ['answers' => ['where-runs' => ['browser']] + $this->correctAnswers()]);
        self::assertStringContainsString('2 z 3', $this->get('quiz'));
        $this->post('quiz', ['answers' => $this->correctAnswers()]);
        $this->post('checklist', ['items' => ['runs', 'bonus', 'made-up']]);
        self::assertStringContainsString('notice=incomplete', $this->post('complete')->headers['Location']);

        $this->post('checklist', ['items' => ['runs', 'source']]);
        // Everything else is done, but the automatic check has not passed yet.
        self::assertStringContainsString('notice=incomplete', $this->post('complete')->headers['Location']);
        $this->recordPassedRun();
        $response = $this->post('complete');

        self::assertSame(303, $response->status);
        self::assertStringContainsString('notice=completed', $response->headers['Location']);
        self::assertStringContainsString('Dokončeno', $this->get('completion'));
    }

    private function recordPassedRun(): void
    {
        $runs = new TestRunRepository(Database::open($this->config->databasePath));
        $runs->enqueue('web-development', 'web-001', 'web-development/web-001', 2, 2, 'php-basic', time());
        $run = $runs->claim(time());
        self::assertNotNull($run);
        $runs->finish($run['id'], 'passed', '', [], time());
    }

    public function testEditorCommandTakesThePathLiterally(): void
    {
        self::assertSame("code '/home/a/\$(rm)'", WorkspaceService::editorCommand('/home/a/$(rm)'));
        self::assertSame("code '/home/O'\\''Neil'", WorkspaceService::editorCommand("/home/O'Neil"));
        self::assertSame('code "C:\\Moje práce"', WorkspaceService::editorCommand('C:\\Moje práce'));
        self::assertSame("code 'C:\\a\$b'", WorkspaceService::editorCommand('C:\\a$b'));
    }

    public function testReadingAStartedLessonMakesItTheOneToContinue(): void
    {
        $this->post('workspace');
        $pdo = Database::open($this->config->databasePath);
        $pdo->exec("UPDATE lesson_progress SET last_opened_at = '2000-01-01T00:00:00+00:00'");

        $this->get('examples');

        $opened = $pdo->query('SELECT last_opened_at FROM lesson_progress');
        self::assertNotFalse($opened);
        self::assertNotSame('2000-01-01T00:00:00+00:00', $opened->fetchColumn());
    }

    public function testTestHistoryHasPages(): void
    {
        $page = $this->kernel()->handle(new Request('GET', '/tests', 'localhost', ['page' => '2']));

        self::assertSame(200, $page->status);
        self::assertStringContainsString('href="/tests?page=1"', $page->body);
    }

    public function testExportHoldsNoCheckThatStillSeemsToRun(): void
    {
        $this->post('workspace');
        (new TestRunRepository(Database::open($this->config->databasePath)))
            ->enqueue('web-development', 'web-001', 'web-development/web-001', 1, 1, 'php-basic', time());

        putenv('PDA_STORAGE_DIR=' . $this->tmp . '/storage');
        try {
            $output = [];
            $script = escapeshellarg(dirname(__DIR__, 2) . '/bin/export');
            exec(escapeshellarg(PHP_BINARY) . " $script", $output, $exit);
        } finally {
            putenv('PDA_STORAGE_DIR');
        }

        self::assertSame(0, $exit);
        $data = json_decode(implode("\n", $output), true, 16, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
        self::assertSame(['cancelled'], array_column($data['test_runs'], 'status'));
    }

    public function testFinishingKeepsTheTickedButUnsavedItems(): void
    {
        self::assertStringContainsString('form="checklist"', $this->get('completion'));

        $this->post('complete', ['checklist' => '1', 'items' => ['runs']]);

        self::assertMatchesRegularExpression('/value="runs" checked/', $this->get('completion'));
    }

    public function testChangedTestsMarkACompletedLessonAsOutdated(): void
    {
        $study = new StudyRepository(Database::open($this->config->databasePath));
        $study->complete('web-development', 'web-001', 2, 1);

        self::assertStringContainsString('se změnily', $this->get('completion'));
        $study->complete('web-development', 'web-001', 2, 2);
        self::assertStringNotContainsString('se změnily', $this->get('completion'));
    }

    public function testTheLessonLeadsToItsNeighboursAndTheDashboardToTheNextOne(): void
    {
        $page = $this->get('theory');
        self::assertStringContainsString('lessons/setup-010">← 00.10', $page);
        self::assertStringNotContainsString('class="next"', $page);

        $study = new StudyRepository(Database::open($this->config->databasePath));
        $study->complete('web-development', 'setup-001', 1, null);
        $study->skip('web-development', 'setup-002');
        $dashboard = $this->kernel()->handle(new Request('GET', '/', 'localhost'))->body;

        self::assertStringContainsString('Další lekce', $dashboard);
        self::assertStringContainsString('lessons/setup-003">00.03', $dashboard);
    }

    public function testANewCopyRecordsTheVersionOfItsStarter(): void
    {
        $pdo = Database::open($this->config->databasePath);
        $workspaces = new WorkspaceService($pdo, $this->config->workspaceDir, $this->config->workspaceDir);
        $version = static function () use ($pdo): mixed {
            $statement = $pdo->prepare('SELECT starter_version FROM workspaces');
            $statement->execute();

            return $statement->fetchColumn();
        };
        mkdir($this->tmp . '/starter');

        $workspaces->prepare('web-development', 'web-001', $this->tmp . '/starter', 1);
        // The folder already exists, so its files are still those of the first version.
        $workspaces->prepare('web-development', 'web-001', $this->tmp . '/starter', 2);
        self::assertSame(1, $version());

        $workspaces->createCopy('web-development', 'web-001', $this->tmp . '/starter', 2);
        self::assertSame(2, $version());
    }

    public function testSkippingIsNotCompletionAndStudyingResumes(): void
    {
        $this->post('skip');
        self::assertStringContainsString('Přeskočeno', $this->get('theory'));

        $this->post('reading');
        self::assertStringContainsString('Rozpracováno', $this->get('theory'));
        $dashboard = $this->kernel()->handle(new Request('GET', '/', 'localhost'))->body;
        self::assertStringContainsString('Pokračovat', $dashboard);
    }

    public function testHintsAndExplanationsStayHiddenUntilAskedFor(): void
    {
        self::assertStringNotContainsString('kde začít', $this->get('hints'));
        self::assertStringNotContainsString('jen to, co kód vypsal', $this->get('quiz'));

        $this->post('hint');

        $hints = $this->get('hints');
        self::assertStringContainsString('kde začít', $hints);
        self::assertStringNotContainsString('jak na to', $hints);
    }

    public function testWorkspaceIsCreatedOnceAndNeverOverwritten(): void
    {
        $file = $this->config->workspaceDir . '/web-development/web-001/index.php';
        $this->post('workspace');
        self::assertFileExists($file);
        file_put_contents($file, 'my own work');

        $this->post('workspace');
        self::assertSame('my own work', file_get_contents($file));

        $this->post('workspace-copy');
        self::assertSame('my own work', file_get_contents($file));
        self::assertFileExists($this->config->workspaceDir . '/web-development/web-001-2/index.php');
        self::assertStringContainsString('web-001-2', $this->get('assignment'));
    }

    public function testWorkspaceRefusesLinkedCourseDirectory(): void
    {
        mkdir($this->config->workspaceDir);
        mkdir($this->tmp . '/elsewhere');
        if (!@symlink($this->tmp . '/elsewhere', $this->config->workspaceDir . '/web-development')) {
            self::markTestSkipped('This system does not allow creating symlinks.');
        }

        $response = $this->post('workspace');

        self::assertStringContainsString('notice=workspace-failed', $response->headers['Location']);
        self::assertSame(['.', '..'], scandir($this->tmp . '/elsewhere'));
    }

    public function testForgedRequestsAreRefused(): void
    {
        self::assertSame(403, $this->post('skip', ['token' => str_repeat('0', 64)])->status);
        self::assertSame(403, $this->post('skip', ['token' => ['x']])->status);
        self::assertSame(403, $this->post('skip', origin: 'http://localhost:8000')->status);
        self::assertSame(403, $this->post('skip', origin: 'null')->status);
        self::assertStringNotContainsString('Přeskočeno', $this->get('theory'));
    }

    public function testPlannedLessonAcceptsNoActions(): void
    {
        preg_match('/name="token" value="([0-9a-f]{64})"/', $this->get('theory'), $match);
        $request = new Request(
            'POST',
            '/courses/web-development/lessons/web-002/complete',
            'localhost',
            [],
            ['token' => $match[1] ?? ''],
        );

        self::assertSame(404, $this->kernel()->handle($request)->status);
    }
}
