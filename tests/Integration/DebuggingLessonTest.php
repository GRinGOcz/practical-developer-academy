<?php

declare(strict_types=1);

namespace Pda\Tests\Integration;

use Pda\Learning\LessonReader;
use Pda\Runner\PhpBasicProfile;
use Pda\Tests\Support\LocalSandbox;
use Pda\Tests\TemporaryDirectory;
use PHPUnit\Framework\TestCase;

/** Lesson 00.09: the broken page must fail its checks and a repaired one must pass them. */
final class DebuggingLessonTest extends TestCase
{
    use TemporaryDirectory;

    private const LESSON = __DIR__ . '/../../courses/web-development/setup/setup-009';

    /** @return string the outcome of each case */
    private function check(string $page): string
    {
        $this->writeFile('source/index.php', $page);
        $this->writeFile('source/cenik.php', (string) file_get_contents(self::LESSON . '/starter/cenik.php'));
        $content = (new LessonReader())->read(self::LESSON, 'setup-009');
        $report = (new PhpBasicProfile(new LocalSandbox()))
            ->check($this->tmp . '/source', 'index.php', $content->testCases, fn (): bool => false);

        return implode(' ', array_column($report['cases'], 'status'));
    }

    public function testBrokenStarterFailsAndRepairedPagePasses(): void
    {
        $broken = (string) file_get_contents(self::LESSON . '/starter/index.php');
        self::assertStringStartsWith('fail', $this->check($broken));

        // The repairs live only in this test, never in anything the student receives.
        $repaired = strtr($broken, [
            'cenyk.php' => 'cenik.php',
            "Na rohu'" => "Na rohu';",
            "'chlebb'" => "'chleb'",
            '$customr)' => '$customer)',
        ]);
        self::assertSame('pass pass pass pass', $this->check($repaired));
    }
}
