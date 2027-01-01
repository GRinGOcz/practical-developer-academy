<?php

declare(strict_types=1);

namespace Pda\Tests\Unit;

use Pda\Learning\CourseLoader;
use Pda\Learning\InvalidManifest;
use Pda\Tests\CourseFixture;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CourseLoaderTest extends TestCase
{
    use CourseFixture;

    public function testLoadsValidCourse(): void
    {
        $this->writeCourse();
        $course = (new CourseLoader())->load($this->tmp);

        self::assertSame('demo', $course->id);
        self::assertSame(3, $course->lessons[0]['contentVersion']);
        self::assertSame(['demo-001'], $course->lessons[1]['prerequisites']);
    }

    public function testHashIgnoresLineEndingsButNotContent(): void
    {
        $this->writeCourse();
        $loader = new CourseLoader();
        $hash = $loader->load($this->tmp)->hash;

        $theory = $this->tmp . '/basics/demo-001/theory.md';
        file_put_contents($theory, "## theory\r\n");
        self::assertSame($hash, $loader->load($this->tmp)->hash);
        file_put_contents($theory, "## changed\n");
        self::assertNotSame($hash, $loader->load($this->tmp)->hash);
    }

    /** @return iterable<string, array{array<string, mixed>, array<string, mixed>, array<string, mixed>, string}> */
    public static function invalidCourses(): iterable
    {
        yield 'duplicate ID' => [[], ['id' => 'demo-001'], [], 'duplicitní ID'];
        yield 'duplicate order' => [[], ['order' => 1], [], 'duplicitní pořadí'];
        yield 'unsafe ID' => [[], ['id' => '../x'], [], 'slug'];
        yield 'unknown status' => [[], ['status' => 'done'], [], 'status'];
        yield 'unknown group' => [[], ['groupId' => 'nope'], [], 'neznámá skupina'];
        yield 'missing prerequisite' => [[], ['prerequisites' => ['demo-999']], [], 'neexistující předpoklad'];
        yield 'cycle' => [['prerequisites' => ['demo-002']], [], [], 'cyklus'];
        yield 'traversal' => [['path' => 'basics/../basics/demo-001'], [], [], 'nepovolenou cestu'];
        yield 'absolute path' => [['path' => '/etc'], [], [], 'nepovolenou cestu'];
        yield 'Windows drive' => [['path' => 'C:/temp'], [], [], 'nepovolenou cestu'];
        yield 'backslash' => [['path' => 'basics\\demo-001'], [], [], 'nepovolenou cestu'];
        yield 'ready without directory' => [['path' => 'basics/none'], [], [], 'neexistuje'];
        yield 'ID mismatch' => [[], [], ['id' => 'other'], 'liší'];
        yield 'bad version' => [[], [], ['contentVersion' => 0], 'contentVersion'];
        yield 'missing files' => [[], [], ['files' => []], 'povinný soubor'];
        yield 'no completion rule' => [[], [], ['completion' => []], 'alespoň jednu část'];
        yield 'quiz required but missing' => [[], [], ['completion' => ['requireQuiz' => true]], 'chybí'];
        yield 'starter outside lesson' => [
            [], [], ['workspace' => ['starterPath' => '../..', 'entrypoint' => 'course.json']], 'workspace',
        ];
        yield 'unknown runner' => [[], [], ['runner' => ['profile' => 'sh -c']], 'profile'];
        yield 'runner not built yet' => [[], [], ['runner' => ['profile' => 'php-db']], 'profile'];
        yield 'schema version' => [[], [], ['schemaVersion' => 2], 'schemaVersion'];
    }

    /**
     * @param array<string, mixed> $ready
     * @param array<string, mixed> $planned
     * @param array<string, mixed> $manifest
     */
    #[DataProvider('invalidCourses')]
    public function testRejectsInvalidCourse(array $ready, array $planned, array $manifest, string $error): void
    {
        $this->writeCourse($ready, $planned, $manifest);

        $this->expectException(InvalidManifest::class);
        $this->expectExceptionMessage($error);
        (new CourseLoader())->load($this->tmp);
    }

    public function testRejectsBrokenJson(): void
    {
        $this->writeFile('course.json', '{');

        $this->expectException(InvalidManifest::class);
        $this->expectExceptionMessage('neplatný JSON');
        (new CourseLoader())->load($this->tmp);
    }

    public function testRejectsSymlinkedLessonFile(): void
    {
        $this->writeCourse();
        $this->writeFile('secret.md', 'x');
        $theory = $this->tmp . '/basics/demo-001/theory.md';
        unlink($theory);
        if (!@symlink($this->tmp . '/secret.md', $theory)) {
            self::markTestSkipped('This system does not allow creating symlinks.');
        }

        $this->expectException(InvalidManifest::class);
        $this->expectExceptionMessage('nepovolenou cestu');
        (new CourseLoader())->load($this->tmp);
    }

    /** The shipped course must always match the curriculum. */
    public function testShippedCourseHasCompleteOutline(): void
    {
        $course = (new CourseLoader())->load(dirname(__DIR__, 2) . '/courses/web-development');
        $ids = array_column($course->lessons, 'id');
        $expected = array_merge(
            array_map(static fn (int $n): string => sprintf('setup-%03d', $n), range(1, 10)),
            array_map(static fn (int $n): string => sprintf('web-%03d', $n), range(1, 190)),
        );

        self::assertSame($expected, $ids);
    }
}
