<?php

declare(strict_types=1);

namespace Pda\Tests;

/** Writes a small course with one ready and one planned lesson into the temporary directory. */
trait CourseFixture
{
    use TemporaryDirectory;

    /**
     * @param array<string, mixed> $ready overrides of the ready lesson entry
     * @param array<string, mixed> $planned overrides of the planned lesson entry
     * @param array<string, mixed> $manifest overrides of lesson.json
     */
    private function writeCourse(array $ready = [], array $planned = [], array $manifest = []): void
    {
        $lesson = static fn (string $id, int $order, string $status): array => [
            'id' => $id, 'number' => (string) $order, 'order' => $order, 'groupId' => 'basics',
            'title' => "Lekce $id", 'summary' => 'Cíl.', 'status' => $status, 'prerequisites' => [],
        ];
        $this->writeFile('course.json', (string) json_encode([
            'schemaVersion' => 1, 'id' => 'demo', 'title' => 'Demo <kurz>', 'language' => 'cs', 'version' => 1,
            'groups' => [['id' => 'basics', 'stage' => 'study', 'title' => 'Základy']],
            'lessons' => [
                array_merge($lesson('demo-001', 1, 'ready'), ['path' => 'basics/demo-001'], $ready),
                array_merge($lesson('demo-002', 2, 'planned'), ['prerequisites' => ['demo-001']], $planned),
            ],
        ]));

        $files = [];
        foreach (['theory', 'examples', 'assignment', 'hints', 'summary'] as $name) {
            $files[$name] = "$name.md";
            $text = $name === 'hints' ? "## Směr\nA\n\n## Postup\nB\n" : "## $name\n";
            $this->writeFile("basics/demo-001/$name.md", $text);
        }
        $this->writeFile('basics/demo-001/lesson.json', (string) json_encode(array_merge(
            [
                'schemaVersion' => 1, 'id' => 'demo-001', 'contentVersion' => 3, 'estimatedMinutes' => 30,
                'files' => $files, 'completion' => ['requireReading' => true],
            ],
            $manifest,
        )));
    }
}
