<?php

declare(strict_types=1);

namespace Pda\Progress;

use Pda\Learning\LessonContent;
use Pda\Testing\TestRunRepository;

/** Rules of studying: what a submitted quiz scores and when a lesson may be completed. */
final readonly class StudyService
{
    public function __construct(private StudyRepository $repository, private TestRunRepository $runs)
    {
    }

    /** @param array<mixed> $submitted raw form data, question ID => chosen option IDs */
    public function submitQuiz(string $courseId, string $lessonId, LessonContent $content, array $submitted): void
    {
        $answers = [];
        $score = 0;
        foreach ($content->questions as $question) {
            $given = $submitted[$question['id']] ?? [];
            $allowed = array_column($question['options'], 'id');
            $chosen = array_values(array_unique(array_intersect(
                $allowed,
                array_filter(is_array($given) ? $given : [], is_string(...)),
            )));
            $answers[$question['id']] = $chosen;
            if (array_diff($chosen, $question['correct']) === [] && count($chosen) === count($question['correct'])) {
                $score++;
            }
        }

        $this->repository->saveQuizAttempt(
            $courseId,
            $lessonId,
            $content->contentVersion,
            $score,
            count($content->questions),
            $answers,
        );
    }

    /** @param array<mixed> $submitted raw list of checked item IDs */
    public function saveChecklist(string $courseId, string $lessonId, LessonContent $content, array $submitted): void
    {
        $known = array_column($content->checklist, 'id');
        $checked = array_values(array_intersect($known, array_filter($submitted, is_string(...))));
        $this->repository->saveChecklist($courseId, $lessonId, $content->contentVersion, $checked);
    }

    /** Reveals the next hint in order; hints cannot be skipped ahead. */
    public function revealNextHint(string $courseId, string $lessonId, LessonContent $content): void
    {
        $remaining = array_diff(array_keys($content->hints), $this->repository->revealedHints($courseId, $lessonId));
        $next = reset($remaining);
        if ($next !== false) {
            $this->repository->revealHint($courseId, $lessonId, $next);
        }
    }

    /**
     * The required parts of the current content version and whether each is met.
     *
     * @return list<array{label: string, met: bool}>
     */
    public function requirements(string $courseId, string $lessonId, LessonContent $content): array
    {
        $version = $content->contentVersion;
        $requirements = [];
        if ($content->completion['reading']) {
            $requirements[] = [
                'label' => 'Výklad přečtený',
                'met' => $this->repository->progress($courseId, $lessonId)['reading_version'] === $version,
            ];
        }
        if ($content->completion['quiz']) {
            $requirements[] = [
                'label' => 'Všechny otázky zodpovězené správně',
                'met' => $this->repository->hasPassedQuiz($courseId, $lessonId, $version),
            ];
        }
        if ($content->completion['checklist']) {
            $required = array_column(array_filter($content->checklist, fn (array $i): bool => $i['required']), 'id');
            $checked = $this->repository->checkedItems($courseId, $lessonId, $version);
            $requirements[] = [
                'label' => 'Povinné body kontrolního seznamu (sebehodnocení)',
                'met' => array_diff($required, $checked) === [],
            ];
        }
        if ($content->completion['tests']) {
            $requirements[] = [
                // Any passed run of the current tests counts, not only the latest one.
                'label' => 'Automatická kontrola aspoň jednou prošla (platí i dřívější úspěšný běh)',
                'met' => $content->testSuiteVersion !== null
                    && $this->runs->hasPassed($courseId, $lessonId, $version, $content->testSuiteVersion),
            ];
        }

        return $requirements;
    }

    public function complete(string $courseId, string $lessonId, LessonContent $content): bool
    {
        foreach ($this->requirements($courseId, $lessonId, $content) as $requirement) {
            if (!$requirement['met']) {
                return false;
            }
        }
        $this->repository->complete(
            $courseId,
            $lessonId,
            $content->contentVersion,
            $content->completion['tests'] ? $content->testSuiteVersion : null,
        );

        return true;
    }
}
