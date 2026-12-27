<?php

declare(strict_types=1);

namespace Pda\Learning;

/**
 * A course that has already passed validation.
 *
 * @phpstan-type Group array{id: string, stage: string, title: string}
 * @phpstan-type Lesson array{id: string, number: string, order: int, groupId: string, title: string,
 *     summary: string, status: string, prerequisites: list<string>, contentVersion: ?int,
 *     testSuiteVersion: ?int, contentPath: ?string}
 */
final readonly class Course
{
    /**
     * @param list<Group> $groups
     * @param list<Lesson> $lessons
     */
    public function __construct(
        public string $id,
        public string $title,
        public string $language,
        public int $version,
        public string $hash,
        public array $groups,
        public array $lessons,
    ) {
    }
}
