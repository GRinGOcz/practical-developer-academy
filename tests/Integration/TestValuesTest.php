<?php

declare(strict_types=1);

namespace Pda\Tests\Integration;

use Pda\Runner\PhpBasicProfile;
use Pda\Testing\InvalidSuite;
use Pda\Testing\Suite;
use Pda\Tests\Support\LocalSandbox;
use Pda\Tests\TemporaryDirectory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Checks that put their own numbers, files and arguments into a solution, as module 01 needs. */
final class TestValuesTest extends TestCase
{
    use TemporaryDirectory;

    private const PAGE = <<<'PHP'
        <?php
        $km = 12000;
        $urgent = false;
        function service(int $km): string { return $km >= 15000 ? 'servis' : 'ok'; }
        $news = json_decode((string) @file_get_contents(__DIR__ . '/data/news.json'), true);
        ?>
        <p id="state"><?= $urgent ? 'hned' : service($km) ?></p>
        <p id="news"><?= is_array($news) ? count($news) : 'nedostupné' ?></p>
        PHP;

    /** @param array<string, mixed> $case */
    private function verdict(array $case): string
    {
        $this->writeFile('source/index.php', self::PAGE);
        $this->writeFile('source/data/news.json', '["a"]');
        $suite = Suite::parse((string) json_encode(['cases' => [
            $case + ['id' => 'case', 'label' => 'Case', 'required' => true, 'feedback' => 'Text'],
        ]]));
        $report = (new PhpBasicProfile(new LocalSandbox()))
            ->check($this->tmp . '/source', 'index.php', $suite, static fn (): bool => false);
        self::assertSame(self::PAGE, file_get_contents($this->tmp . '/source/index.php'));

        return $report['cases'][0]['status'];
    }

    /** @return iterable<string, array{string, array<string, mixed>}> */
    public static function cases(): iterable
    {
        $page = ['check' => 'page-with', 'element' => 'state'];
        $news = ['check' => 'page-with', 'element' => 'news'];
        $call = ['check' => 'function-returns', 'function' => 'service'];
        yield 'below the limit' => ['pass', $page + ['set' => ['km' => 14999], 'equals' => 'ok']];
        yield 'at the limit' => ['pass', $page + ['set' => ['km' => 15000], 'equals' => 'servis']];
        yield 'a boolean' => ['pass', $page + ['set' => ['urgent' => true], 'equals' => 'hned']];
        yield 'wrong answer' => ['fail', $page + ['set' => ['km' => 15000], 'equals' => 'ok']];
        yield 'no such variable' => ['fail', $page + ['set' => ['miles' => 1], 'equals' => 'ok']];
        yield 'broken file' => ['pass', $news + ['files' => ['data/news.json' => '{'], 'equals' => 'nedostupné']];
        yield 'missing file' => ['pass', $news + ['files' => ['data/news.json' => null], 'equals' => 'nedostupné']];
        yield 'function result' => ['pass', $call + ['args' => [15000], 'returns' => 'servis']];
        yield 'function wrong' => ['fail', $call + ['args' => [1], 'returns' => 'servis']];
        yield 'wrong argument type' => ['fail', $call + ['args' => ['x'], 'returns' => 'ok']];
        yield 'missing function' => [
            'fail', ['check' => 'function-returns', 'function' => 'nothing', 'args' => [], 'returns' => null],
        ];
    }

    /** @param array<string, mixed> $case */
    #[DataProvider('cases')]
    public function testCheck(string $expected, array $case): void
    {
        self::assertSame($expected, $this->verdict($case));
    }

    public function testAFileOutsideTheWorkspaceIsRefused(): void
    {
        $this->expectException(InvalidSuite::class);

        $this->verdict(['check' => 'page-with', 'element' => 'state', 'equals' => 'ok', 'files' => ['../x' => '']]);
    }
}
