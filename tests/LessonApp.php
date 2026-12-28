<?php

declare(strict_types=1);

namespace Pda\Tests;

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

/** The whole application with the shipped course, working in a temporary directory. */
trait LessonApp
{
    use TemporaryDirectory {
        setUp as createDirectory;
        tearDown as removeDirectory;
    }

    private const LESSON = '/courses/web-development/lessons/web-001';
    private const TOKEN = 'test-token-0123456789abcdef0123456789abcdef';

    private Config $config;
    private ?Kernel $kernel = null;

    protected function setUp(): void
    {
        $this->createDirectory();
        $root = dirname(__DIR__);
        $this->config = Config::fromEnvironment($root, [
            'PDA_STORAGE_DIR' => $this->tmp . '/storage',
            'PDA_WORKSPACE_DIR' => $this->tmp . '/moje práce',
            'PDA_RUNNER_TOKEN' => self::TOKEN,
        ]);
        $pdo = Database::open($this->config->databasePath);
        (new Migrator($pdo, $root . '/database/migrations'))->migrate();
        $pdo->exec("INSERT INTO profiles (id, display_name, created_at) VALUES (1, 'Student', 'now')");
        (new CatalogSync($pdo))->sync((new CourseLoader())->load($root . '/courses/web-development'));
        $this->kernel = Application::kernel($this->config);
    }

    protected function tearDown(): void
    {
        // Windows cannot delete the database while a connection holds it open.
        $this->kernel = null;
        gc_collect_cycles();
        $this->removeDirectory();
    }

    private function kernel(): Kernel
    {
        return $this->kernel ?? throw new LogicException('The kernel is created in setUp().');
    }

    private function get(string $tab): string
    {
        $response = $this->kernel()->handle(new Request('GET', self::LESSON, 'localhost', ['tab' => $tab]));
        self::assertSame(200, $response->status);

        return $response->body;
    }

    /**
     * @phpstan-impure the answer depends on what was posted before
     *
     * @param array<mixed> $data
     */
    private function post(string $action, array $data = [], ?string $origin = 'http://localhost'): Response
    {
        preg_match('/name="token" value="([0-9a-f]{64})"/', $this->get('theory'), $match);
        $data += ['token' => $match[1] ?? ''];

        return $this->kernel()->handle(
            new Request('POST', self::LESSON . "/$action", 'localhost', [], $data, $origin),
        );
    }
}
