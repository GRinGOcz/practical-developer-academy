<?php

declare(strict_types=1);

namespace Pda\Tests\Integration;

use LogicException;
use Pda\Application;
use Pda\Http\Kernel;
use Pda\Http\Request;
use Pda\Http\Response;
use Pda\Infrastructure\Config;
use Pda\Infrastructure\Database;
use Pda\Infrastructure\Migrator;
use Pda\Learning\CatalogSync;
use Pda\Learning\CourseLoader;
use Pda\Tests\TemporaryDirectory;
use PHPUnit\Framework\TestCase;

/** The pilot lesson from first visit to completion, through the HTTP layer. */
final class StudyFlowTest extends TestCase
{
    use TemporaryDirectory {
        setUp as createDirectory;
        tearDown as removeDirectory;
    }

    private const LESSON = '/courses/web-development/lessons/web-001';

    private Config $config;
    private ?Kernel $kernel = null;

    private function kernel(): Kernel
    {
        return $this->kernel ?? throw new LogicException('The kernel is created in setUp().');
    }

    protected function tearDown(): void
    {
        // Windows cannot delete the database while a connection holds it open.
        $this->kernel = null;
        gc_collect_cycles();
        $this->removeDirectory();
    }

    protected function setUp(): void
    {
        $this->createDirectory();
        $root = dirname(__DIR__, 2);
        $this->config = Config::fromEnvironment($root, [
            'PDA_STORAGE_DIR' => $this->tmp . '/storage',
            'PDA_WORKSPACE_DIR' => $this->tmp . '/moje práce',
        ]);
        $pdo = Database::open($this->config->databasePath);
        (new Migrator($pdo, $root . '/database/migrations'))->migrate();
        $pdo->exec("INSERT INTO profiles VALUES (1, 'Student', 'now')");
        (new CatalogSync($pdo))->sync((new CourseLoader())->load($root . '/courses/web-development'));
        $this->kernel = Application::kernel($this->config);
    }

    private function get(string $tab): string
    {
        $response = $this->kernel()->handle(new Request('GET', self::LESSON, 'localhost', ['tab' => $tab]));
        self::assertSame(200, $response->status);

        return $response->body;
    }

    /** @param array<mixed> $data */
    private function post(string $action, array $data = [], ?string $origin = 'http://localhost'): Response
    {
        preg_match('/name="token" value="([0-9a-f]{64})"/', $this->get('theory'), $match);
        $data += ['token' => $match[1] ?? ''];

        return $this->kernel()->handle(
            new Request('POST', self::LESSON . "/$action", 'localhost', [], $data, $origin),
        );
    }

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
        $this->post('checklist', ['items' => ['runs', 'variables', 'ids', 'escaped', 'bonus', 'made-up']]);
        self::assertStringContainsString('notice=incomplete', $this->post('complete')->headers['Location']);

        $this->post('checklist', ['items' => ['runs', 'variables', 'ids', 'escaped', 'comment']]);
        $response = $this->post('complete');

        self::assertSame(303, $response->status);
        self::assertStringContainsString('notice=completed', $response->headers['Location']);
        self::assertStringContainsString('Dokončeno', $this->get('completion'));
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
