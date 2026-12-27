<?php

declare(strict_types=1);

namespace Pda\Learning;

use PDO;
use Throwable;

/** Mirrors a validated course into the database. Lessons are archived, never deleted. */
final readonly class CatalogSync
{
    public function __construct(private PDO $pdo)
    {
    }

    public function sync(Course $course): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->write($course);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }
    }

    private function write(Course $course): void
    {
        $this->pdo->prepare(
            'INSERT INTO courses (id, title, version, language, manifest_hash) VALUES (?, ?, ?, ?, ?)
             ON CONFLICT (id) DO UPDATE SET title = excluded.title, version = excluded.version,
                 language = excluded.language, manifest_hash = excluded.manifest_hash',
        )->execute([$course->id, $course->title, $course->version, $course->language, $course->hash]);

        $group = $this->pdo->prepare(
            'INSERT INTO lesson_groups (course_id, id, stage, title, display_order) VALUES (?, ?, ?, ?, ?)
             ON CONFLICT (course_id, id) DO UPDATE SET stage = excluded.stage, title = excluded.title,
                 display_order = excluded.display_order',
        );
        foreach ($course->groups as $position => $item) {
            $group->execute([$course->id, $item['id'], $item['stage'], $item['title'], $position]);
        }

        $this->pdo->prepare("UPDATE lessons SET status = 'archived' WHERE course_id = ?")
            ->execute([$course->id]);

        $lesson = $this->pdo->prepare(
            'INSERT INTO lessons (course_id, id, group_id, number, display_order, title, summary, status,
                 content_version, test_suite_version, content_path)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON CONFLICT (course_id, id) DO UPDATE SET group_id = excluded.group_id, number = excluded.number,
                 display_order = excluded.display_order, title = excluded.title, summary = excluded.summary,
                 status = excluded.status, content_version = excluded.content_version,
                 test_suite_version = excluded.test_suite_version, content_path = excluded.content_path',
        );
        foreach ($course->lessons as $item) {
            $lesson->execute([
                $course->id, $item['id'], $item['groupId'], $item['number'], $item['order'], $item['title'],
                $item['summary'], $item['status'], $item['contentVersion'], $item['testSuiteVersion'],
                $item['contentPath'],
            ]);
        }

        $this->pdo->prepare('DELETE FROM lesson_dependencies WHERE course_id = ?')->execute([$course->id]);
        $dependency = $this->pdo->prepare(
            'INSERT INTO lesson_dependencies (course_id, lesson_id, prerequisite_id) VALUES (?, ?, ?)',
        );
        foreach ($course->lessons as $item) {
            foreach ($item['prerequisites'] as $prerequisite) {
                $dependency->execute([$course->id, $item['id'], $prerequisite]);
            }
        }
    }
}
