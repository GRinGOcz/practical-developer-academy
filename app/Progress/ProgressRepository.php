<?php

declare(strict_types=1);

namespace Pda\Progress;

use PDO;

final readonly class ProgressRepository
{
    public const DEFAULT_PROFILE_ID = 1;

    public function __construct(private PDO $pdo)
    {
    }

    public function ensureDefaultProfile(): void
    {
        $statement = $this->pdo->prepare(
            'INSERT OR IGNORE INTO profiles (id, display_name, created_at) VALUES (?, ?, ?)',
        );
        $statement->execute([self::DEFAULT_PROFILE_ID, 'Student', gmdate('c')]);
    }

    /** @return array<string, string> lesson ID => state */
    public function states(string $courseId, int $profileId = self::DEFAULT_PROFILE_ID): array
    {
        $statement = $this->pdo->prepare(
            'SELECT lesson_id, state FROM lesson_progress WHERE profile_id = ? AND course_id = ?',
        );
        $statement->execute([$profileId, $courseId]);

        /** @var array<string, string> $states */
        $states = $statement->fetchAll(PDO::FETCH_KEY_PAIR);

        return $states;
    }
}
