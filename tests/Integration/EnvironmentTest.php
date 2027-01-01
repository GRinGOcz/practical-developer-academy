<?php

declare(strict_types=1);

namespace Pda\Tests\Integration;

use Pda\Http\Request;
use Pda\Http\Response;
use Pda\Infrastructure\Database;
use Pda\Learning\Environments;
use Pda\Learning\InvalidManifest;
use Pda\Learning\LessonReader;
use Pda\Progress\StudyRepository;
use Pda\Tests\LessonApp;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Choosing a system and showing only the instructions that belong to it. */
final class EnvironmentTest extends TestCase
{
    use LessonApp;

    private const SETUP = '/courses/web-development/lessons/setup-002';

    /** @param array<string, string> $query */
    private function page(string $url, array $query = []): string
    {
        $response = $this->kernel()->handle(new Request('GET', $url, 'localhost', $query));
        self::assertSame(200, $response->status);

        return $response->body;
    }

    private function choose(string $environment): Response
    {
        preg_match('/name="token" value="([0-9a-f]{64})"/', $this->page('/settings'), $match);

        return $this->kernel()->handle(new Request(
            'POST',
            '/settings',
            'localhost',
            [],
            ['token' => $match[1] ?? '', 'environment' => $environment],
            'http://localhost',
        ));
    }

    public function testOnlyTheChosenSystemsCommandsAreShown(): void
    {
        $none = $this->page(self::SETUP);
        self::assertStringContainsString('Vyberte systém', $none);
        self::assertStringNotContainsString('pacman -Si', $none);

        self::assertSame(303, $this->choose('cachyos')->status);
        $arch = $this->page(self::SETUP);
        self::assertStringContainsString('pacman -Si php', $arch);
        self::assertStringNotContainsString('apt-cache', $arch);
        self::assertStringContainsString('pacman -Si php', $this->page(self::SETUP . '/markdown'));

        $this->choose('ubuntu');
        self::assertStringContainsString('apt-cache policy', $this->page(self::SETUP));
    }

    public function testAnUnverifiedSystemGetsTheTheoryAndAWarning(): void
    {
        $this->choose('alpine');
        $page = $this->page(self::SETUP);

        self::assertStringContainsString('nemám ověřený postup', $page);
        self::assertStringNotContainsString('pacman -Si', $page);
        self::assertStringNotContainsString('apt-cache', $page);

        $all = $this->page(self::SETUP, ['all' => '1']);
        self::assertStringContainsString('apt-cache', $all);
        self::assertStringContainsString('pacman -Si', $all);
    }

    public function testTheOverviewMarksLessonsWithoutInstructionsForTheSystem(): void
    {
        $mark = 'Bez postupu pro váš systém';
        self::assertStringNotContainsString($mark, $this->page('/courses/web-development'));

        $this->choose('windows');
        // 00.06 and 00.07 have Linux instructions only, 00.02 has them for Windows too.
        self::assertStringContainsString($mark, $this->page('/courses/web-development/lessons/setup-006'));
        self::assertStringNotContainsString($mark, $this->page(self::SETUP));
        self::assertSame(3, substr_count($this->page('/courses/web-development'), $mark));
    }

    public function testUnknownSystemIsRefusedAndProgressSurvivesAChange(): void
    {
        $this->post('reading');
        self::assertSame(422, $this->choose('beos')->status);
        $this->choose('debian');
        $this->choose('fedora');

        $study = new StudyRepository(Database::open($this->config->databasePath));
        self::assertSame('fedora', $study->environment());
        self::assertSame('in_progress', $study->progress('web-development', 'web-001')['state']);
    }

    public function testConfiguratorPutsTogetherOnlyWhatBelongsToTheSystem(): void
    {
        $arch = $this->page('/server', ['system' => 'cachyos', 'database' => '1']);
        self::assertStringContainsString('php-apache', $arch);
        self::assertStringContainsString('mariadb-install-db', $arch);
        self::assertStringNotContainsString('apt install', $arch);
        self::assertStringNotContainsString('mariadb', $this->page('/server', ['system' => 'cachyos']));

        $alpine = $this->page('/server', ['system' => 'alpine', 'database' => '1']);
        self::assertStringContainsString('nemám ověřený postup', $alpine);
        self::assertStringNotContainsString('sudo ', $alpine);

        $windows = $this->page('/server', ['system' => 'windows']);
        self::assertStringContainsString('apachefriends.org', $windows);

        // Nothing chosen and nothing saved: ask, do not guess.
        self::assertStringNotContainsString('sudo ', $this->page('/server', ['system' => 'beos']));
    }

    /** On Windows a path assembled by the application mixes both kinds of slashes. */
    public function testReaderAcceptsADirectoryThatIsNotCanonical(): void
    {
        $course = dirname(__DIR__, 2) . '/courses/web-development';

        self::assertNotEmpty((new LessonReader())->read("$course/./setup/setup-003", 'setup-003')->variants);
    }

    public function testTheMostPreciseReadyVariantWins(): void
    {
        $variant = fn (string $selector, bool $ready = true): array => ['for' => [$selector], 'ready' => $ready,
            'text' => $selector, 'verifiedAt' => '', 'verifiedOn' => '', 'sources' => []];
        $variants = [$variant('os:linux'), $variant('family:pacman'), $variant('cachyos', false)];
        $environments = new Environments();

        self::assertSame('family:pacman', $environments->match($variants, 'cachyos')['text'] ?? null);
        self::assertSame('os:linux', $environments->match($variants, 'debian')['text'] ?? null);
        self::assertNull($environments->match($variants, 'windows'));
        self::assertNull($environments->match($variants, 'nesmysl'));
    }

    /** @return iterable<string, array{string}> */
    public static function badVariants(): iterable
    {
        $source = '"verifiedAt":"2026-01-01","verifiedOn":"x","sources":["https://example.org"]';
        yield 'unknown system' => ["[{\"for\":[\"family:rpm\"],\"file\":\"v.md\",\"status\":\"planned\"}]"];
        yield 'two for one system' => ['[{"for":["debian"],"file":"v.md","status":"planned"},'
            . '{"for":["debian"],"file":"v.md","status":"planned"}]'];
        yield 'ready but never tried' => ['[{"for":["debian"],"file":"v.md","status":"ready"}]'];
        yield 'outside the lesson' => ["[{\"for\":[\"debian\"],\"file\":\"../v.md\",\"status\":\"ready\",$source}]"];
    }

    #[DataProvider('badVariants')]
    public function testDoubtfulVariantsInvalidateTheLesson(string $variants): void
    {
        $original = dirname(__DIR__, 2) . '/courses/web-development/setup/setup-002';
        foreach ([...(glob("$original/*.*") ?: []), ...(glob("$original/starter/*") ?: [])] as $file) {
            $this->writeFile('lesson/' . substr($file, strlen($original) + 1), (string) file_get_contents($file));
        }
        $this->writeFile('lesson/v.md', 'text');
        $manifest = json_decode((string) file_get_contents("$original/lesson.json"), true);
        $manifest['variants'] = json_decode($variants, true);
        $this->writeFile('lesson/lesson.json', (string) json_encode($manifest));

        $this->expectException(InvalidManifest::class);
        (new LessonReader())->read($this->tmp . '/lesson', 'setup-002');
    }
}
