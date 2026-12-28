<?php

declare(strict_types=1);

namespace Pda\Learning;

/**
 * Validated content of one ready lesson.
 *
 * @phpstan-type Question array{id: string, type: string, question: string,
 *     options: list<array{id: string, text: string}>, correct: list<string>, explanation: string}
 * @phpstan-type ChecklistItem array{id: string, label: string, required: bool}
 * @phpstan-type Variant array{for: list<string>, ready: bool, text: string, verifiedAt: string,
 *     verifiedOn: string, sources: list<string>}
 * @phpstan-import-type TestCaseSpec from \Pda\Testing\Suite
 * @phpstan-type Completion array{reading: bool, quiz: bool, checklist: bool, tests: bool}
 */
final readonly class LessonContent
{
    /**
     * @param array<string, string> $texts Markdown by section: theory, examples, assignment, summary
     * @param array<string, string> $hints Markdown by hint ID, in the order they are revealed
     * @param list<Question> $questions
     * @param list<ChecklistItem> $checklist
     * @param Completion $completion
     * @param list<TestCaseSpec> $testCases
     * @param list<Variant> $variants
     */
    public function __construct(
        public int $contentVersion,
        public ?int $testSuiteVersion,
        public array $texts,
        public array $hints,
        public array $questions,
        public array $checklist,
        public array $completion,
        public ?string $starterDir,
        public ?string $entrypoint,
        public int $estimatedMinutes,
        public array $testCases,
        public ?string $runnerProfile,
        public array $variants = [],
    ) {
    }
}
