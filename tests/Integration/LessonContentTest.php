<?php

declare(strict_types=1);

namespace Pda\Tests\Integration;

use Pda\Learning\CourseLoader;
use Pda\Learning\MarkdownRenderer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Every example in the shipped lessons really produces the output the lesson claims. */
final class LessonContentTest extends TestCase
{
    private const COURSES = __DIR__ . '/../../courses';

    /** @return iterable<string, array{string, string}> */
    public static function examples(): iterable
    {
        foreach (self::lessonTexts() as $name => $file) {
            $markdown = str_replace("\r\n", "\n", (string) file_get_contents($file));
            preg_match_all('/^```php\n(.*?)^```\n\n```output\n(.*?)^```$/ms', $markdown, $matches, PREG_SET_ORDER);
            foreach ($matches as $index => $match) {
                yield "$name #$index" => [$match[1], $match[2]];
            }
        }
    }

    /**
     * Every Markdown file of every ready lesson, however deep its directory is.
     *
     * @return iterable<string, string> "lesson/file" => path
     */
    private static function lessonTexts(): iterable
    {
        foreach (glob(self::COURSES . '/*', GLOB_ONLYDIR) ?: [] as $root) {
            foreach ((new CourseLoader())->load($root)->lessons as $lesson) {
                if ($lesson['contentPath'] === null) {
                    continue;
                }
                $directory = "$root/{$lesson['contentPath']}";
                foreach ([...glob("$directory/*.md") ?: [], ...glob("$directory/*/*.md") ?: []] as $file) {
                    yield "{$lesson['id']}/" . substr($file, strlen($directory) + 1) => $file;
                }
            }
        }
    }

    public function testTextsOfEveryReadyLessonAreSearched(): void
    {
        $names = array_keys(iterator_to_array(self::lessonTexts()));

        self::assertContains('setup-001/theory.md', $names);
        self::assertContains('web-001/examples.md', $names);
    }

    #[DataProvider('examples')]
    public function testExamplePrintsStatedOutput(string $code, string $expected): void
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'pda');
        file_put_contents($file, $code);
        $process = proc_open([PHP_BINARY, '-d', 'error_reporting=-1', $file], [1 => ['pipe', 'w']], $pipes);
        self::assertNotFalse($process);
        $output = str_replace("\r\n", "\n", (string) stream_get_contents($pipes[1]));
        fclose($pipes[1]);
        $exit = proc_close($process);
        unlink($file);

        self::assertSame(0, $exit);
        self::assertSame(rtrim($expected), rtrim($output));
    }

    public function testStarterIsValidPhpAndNotTheSolution(): void
    {
        $starter = self::COURSES . '/web-development/fundamentals/01-php-basics/web-001/starter/index.php';
        exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($starter), $output, $exit);

        self::assertSame(0, $exit);
        self::assertStringNotContainsString('htmlspecialchars', (string) file_get_contents($starter));
    }

    public function testMarkdownNeverPassesHtmlOrScriptLinks(): void
    {
        $html = (new MarkdownRenderer())->render(
            "<script>alert(1)</script>\n\n[x](javascript:alert(1)) <img src=x onerror=alert(1)>",
        )['html'];

        self::assertStringNotContainsString('<script', $html);
        self::assertStringNotContainsString('<img', $html);
        self::assertStringNotContainsString('href="javascript', $html);
    }
}
