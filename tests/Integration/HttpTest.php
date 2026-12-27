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
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HttpTest extends TestCase
{
    use TemporaryDirectory {
        setUp as createDirectory;
        tearDown as removeDirectory;
    }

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
        $config = Config::fromEnvironment($root, ['PDA_STORAGE_DIR' => $this->tmp]);
        $pdo = Database::open($config->databasePath);
        (new Migrator($pdo, $root . '/database/migrations'))->migrate();
        (new CatalogSync($pdo))->sync((new CourseLoader())->load($root . '/courses/web-development'));
        $this->kernel = Application::kernel($config);
    }

    private function request(string $path, string $method = 'GET', string $host = '127.0.0.1:8080'): Response
    {
        return $this->kernel()->handle(new Request($method, $path, $host));
    }

    /** @return iterable<string, array{string, string}> */
    public static function pages(): iterable
    {
        yield 'dashboard' => ['/', 'Připravené lekce'];
        yield 'courses' => ['/courses', 'Vývoj webových aplikací'];
        yield 'course' => ['/courses/web-development', 'Základy PHP v praxi'];
        yield 'planned lesson' => ['/courses/web-development/lessons/web-002', 'zatím jen v osnově'];
        yield 'assignments' => ['/assignments', 'Fotografka'];
        yield 'projects' => ['/projects', 'E-shop'];
        yield 'ready lesson' => ['/courses/web-development/lessons/web-001', 'K čemu PHP je'];
        yield 'health' => ['/health', 'ok'];
    }

    #[DataProvider('pages')]
    public function testPageRenders(string $path, string $expected): void
    {
        $response = $this->request($path);

        self::assertSame(200, $response->status);
        self::assertStringContainsString($expected, $response->body);
        self::assertStringContainsString("default-src 'self'", $response->headers['Content-Security-Policy']);
    }

    public function testPagesUseNoInlineScriptsStylesOrRemoteAssets(): void
    {
        $body = $this->request('/courses/web-development')->body;

        self::assertDoesNotMatchRegularExpression('#<script(?![^>]*\ssrc=)|<style| style=|(src|href)="https?:#', $body);
    }

    /** @return iterable<string, array{string}> */
    public static function unroutable(): iterable
    {
        yield 'config' => ['/config/app.php'];
        yield 'database' => ['/storage/database/academy.sqlite'];
        yield 'manifest' => ['/courses/web-development/course.json'];
        yield 'traversal' => ['/courses/../composer.json'];
        yield 'unknown course' => ['/courses/nope'];
        yield 'unknown lesson' => ['/courses/web-development/lessons/web-999'];
    }

    #[DataProvider('unroutable')]
    public function testInternalAndUnknownPathsAreNotFound(string $path): void
    {
        self::assertSame(404, $this->request($path)->status);
    }

    public function testForeignHostIsRefused(): void
    {
        self::assertSame(421, $this->request('/', host: 'evil.example')->status);
        self::assertSame(421, $this->request('/', host: 'localhost.evil.example:8080')->status);
        self::assertSame(200, $this->request('/', host: 'localhost:9000')->status);
    }

    public function testWrongMethodIsRefused(): void
    {
        $response = $this->request('/', 'POST');

        self::assertSame(405, $response->status);
        self::assertSame('GET', $response->headers['Allow']);
    }
}
