<?php

declare(strict_types=1);

namespace Pda\Learning;

use PDO;
use PDOStatement;

/**
 * Read side of the catalog, used by the web interface.
 *
 * @phpstan-type LessonRow array{id: string, group_id: string, number: string, title: string,
 *     summary: string, status: string, stage: string, group_title: string, content_path: ?string}
 * @phpstan-type GroupRow array{id: string, stage: string, title: string, lessons: list<LessonRow>}
 */
final readonly class LessonCatalog
{
    private const SELECT = 'SELECT l.id, l.group_id, l.number, l.title, l.summary, l.status, l.content_path,
            g.stage, g.title AS group_title
        FROM lessons l JOIN lesson_groups g ON g.course_id = l.course_id AND g.id = l.group_id
        WHERE l.course_id = ? AND l.status <> \'archived\'';

    public function __construct(private PDO $pdo)
    {
    }

    /** @return array{id: string, title: string}|null */
    public function course(string $courseId): ?array
    {
        /** @var list<array{id: string, title: string}> $rows */
        $rows = $this->run('SELECT id, title FROM courses WHERE id = ?', [$courseId])->fetchAll();

        return $rows[0] ?? null;
    }

    /** @return list<array{id: string, title: string}> */
    public function courses(): array
    {
        /** @var list<array{id: string, title: string}> $rows */
        $rows = $this->run('SELECT id, title FROM courses ORDER BY title', [])->fetchAll();

        return $rows;
    }

    /**
     * @param list<string> $stages
     * @return list<GroupRow>
     */
    public function groups(string $courseId, array $stages): array
    {
        /** @var list<LessonRow> $rows */
        $rows = $this->run(self::SELECT . ' ORDER BY g.display_order, l.display_order', [$courseId])->fetchAll();

        $groups = [];
        foreach ($rows as $row) {
            if (!in_array($row['stage'], $stages, true)) {
                continue;
            }
            $groups[$row['group_id']] ??= [
                'id' => $row['group_id'],
                'stage' => $row['stage'],
                'title' => $row['group_title'],
                'lessons' => [],
            ];
            $groups[$row['group_id']]['lessons'][] = $row;
        }

        return array_values($groups);
    }

    /** @return LessonRow|null */
    public function lesson(string $courseId, string $lessonId): ?array
    {
        /** @var list<LessonRow> $rows */
        $rows = $this->run(self::SELECT . ' AND l.id = ?', [$courseId, $lessonId])->fetchAll();

        return $rows[0] ?? null;
    }

    /** @return list<array{id: string, number: string, title: string}> */
    public function prerequisites(string $courseId, string $lessonId): array
    {
        /** @var list<array{id: string, number: string, title: string}> $rows */
        $rows = $this->run(
            'SELECT l.id, l.number, l.title FROM lesson_dependencies d
             JOIN lessons l ON l.course_id = d.course_id AND l.id = d.prerequisite_id
             WHERE d.course_id = ? AND d.lesson_id = ? ORDER BY l.display_order',
            [$courseId, $lessonId],
        )->fetchAll();

        return $rows;
    }

    /**
     * The nearest ready lessons before and after, in the order of the curriculum.
     *
     * @return array{previous: ?LessonRow, next: ?LessonRow}
     */
    public function neighbours(string $courseId, string $lessonId): array
    {
        $find = function (string $comparison, string $direction) use ($courseId, $lessonId): ?array {
            /** @var list<LessonRow> $rows */
            $rows = $this->run(
                self::SELECT . " AND l.status = 'ready' AND l.display_order $comparison
                     (SELECT display_order FROM lessons WHERE course_id = l.course_id AND id = ?)
                 ORDER BY l.display_order $direction LIMIT 1",
                [$courseId, $lessonId],
            )->fetchAll();

            return $rows[0] ?? null;
        };

        return ['previous' => $find('<', 'DESC'), 'next' => $find('>', 'ASC')];
    }

    /** @return array{ready: int, planned: int} */
    public function counts(string $courseId): array
    {
        /** @var array<string, int> $counts */
        $counts = $this->run(
            'SELECT status, COUNT(*) FROM lessons WHERE course_id = ? GROUP BY status',
            [$courseId],
        )->fetchAll(PDO::FETCH_KEY_PAIR);

        return ['ready' => $counts['ready'] ?? 0, 'planned' => $counts['planned'] ?? 0];
    }

    /** @param list<string> $params */
    private function run(string $sql, array $params): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement;
    }
}
