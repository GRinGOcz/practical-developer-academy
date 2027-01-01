<?php

declare(strict_types=1);

namespace Pda\Http\Controllers;

use Latte\Runtime\Html;
use Pda\Http\Csrf;
use Pda\Http\HttpError;
use Pda\Http\Request;
use Pda\Http\Response;
use Pda\Http\View;
use Pda\Infrastructure\Logger;
use Pda\Infrastructure\SafePath;
use Pda\Learning\Environments;
use Pda\Learning\LessonCatalog;
use Pda\Learning\LessonContent;
use Pda\Learning\LessonReader;
use Pda\Learning\MarkdownRenderer;
use Pda\Progress\StudyRepository;
use Pda\Progress\StudyService;
use Pda\Testing\TestRunRepository;
use Pda\Workspace\WorkspaceService;
use RuntimeException;

/** @phpstan-import-type LessonRow from LessonCatalog */
final readonly class LessonController
{
    private const TABS = [
        'theory' => 'Teorie',
        'examples' => 'Ukázky',
        'assignment' => 'Zadání',
        'hints' => 'Nápovědy',
        'quiz' => 'Otázky',
        'tests' => 'Testy',
        'completion' => 'Splnění',
    ];

    /** Messages shown after a redirect; the query string only carries the key. */
    private const NOTICES = [
        'read' => 'Označeno jako přečtené.',
        'environment' => 'Volba systému je uložená.',
        'quiz' => 'Odpovědi vyhodnoceny.',
        'saved' => 'Uloženo.',
        'ready' => 'Pracovní složka je připravená.',
        'copied' => 'Vytvořena nová čistá kopie. Dřívější složka zůstala beze změny.',
        'queued' => 'Kontrola je zařazená.',
        'cancelling' => 'Požádal jsem o zrušení kontroly.',
        'no-runner' => 'Runner není spuštěný. Spusťte ho příkazem ./pda start (Windows: .\pda start).',
        'no-workspace' => 'Nejdřív si v záložce Zadání připravte pracovní složku.',
        'workspace-failed' => 'Pracovní složku se nepodařilo vytvořit. Zkontrolujte oprávnění ke složce '
            . 'workspace a spusťte php bin/diagnostics.',
        'completed' => 'Lekce dokončena.',
        'incomplete' => 'Lekci zatím nelze dokončit, některé části chybí.',
        'skipped' => 'Lekce označena jako přeskočená. Nepočítá se mezi dokončené.',
    ];

    public function __construct(
        private LessonCatalog $catalog,
        private LessonReader $reader,
        private MarkdownRenderer $markdown,
        private StudyRepository $repository,
        private StudyService $study,
        private TestRunRepository $runs,
        private WorkspaceService $workspaces,
        private View $view,
        private Csrf $csrf,
        private Logger $logger,
        private Environments $environments,
        private string $coursesDir,
    ) {
    }

    public function show(string $courseId, string $lessonId, Request $request): Response
    {
        $lesson = $this->catalog->lesson($courseId, $lessonId) ?? throw new HttpError(404);
        $params = [
            'active' => match ($lesson['stage']) {
                'assignments' => 'assignments',
                'projects' => 'projects',
                default => 'study',
            },
            'courseId' => $courseId,
            'lesson' => $lesson,
            'prerequisites' => $this->catalog->prerequisites($courseId, $lessonId),
            'neighbours' => $this->catalog->neighbours($courseId, $lessonId),
        ];
        if ($lesson['status'] !== 'ready') {
            return $this->view->render('lessons/planned.latte', $params);
        }

        $content = $this->content($courseId, $lesson);
        $tabs = self::TABS;
        if ($content->testCases === []) {
            unset($tabs['tests']);
        }
        $tab = $request->query['tab'] ?? 'theory';
        if (!is_string($tab) || !isset($tabs[$tab])) {
            throw new HttpError(404);
        }
        $notice = $request->query['notice'] ?? null;
        $this->repository->opened($courseId, $lessonId);
        $progress = $this->repository->progress($courseId, $lessonId);

        return $this->view->render('lessons/detail.latte', $params + [
            'content' => $content,
            'tab' => $tab,
            'tabs' => $tabs,
            'notice' => is_string($notice) ? (self::NOTICES[$notice] ?? null) : null,
            'token' => $this->csrf->token(),
            'action' => "/courses/$courseId/lessons/$lessonId",
            'progress' => $progress,
            'unsupported' => $this->environments->lacks($content->variants, $this->repository->environment()),
            // A completion without a recorded suite version was made against the first suite.
            'outdated' => $progress['completed_content_version'] !== null
                && ($progress['completed_content_version'] < $content->contentVersion
                    || ($content->completion['tests']
                        && ($progress['completed_test_suite_version'] ?? 1) < $content->testSuiteVersion)),
        ] + $this->tabData($tab, $courseId, $lessonId, $content)
          + ($tab === 'theory' ? $this->variantData($content, ($request->query['all'] ?? null) === '1') : []));
    }

    /** The whole lesson as Markdown, for copying. Hints stay hidden until revealed in the lesson. */
    public function markdown(string $courseId, string $lessonId): Response
    {
        [, $content] = $this->ready($courseId, $lessonId);
        $chosen = $this->repository->environment();
        $variant = $chosen === null ? null : $this->environments->match($content->variants, $chosen);
        $text = implode("\n\n", [
            "# Teorie\n\n" . trim($content->texts['theory'] . "\n\n" . ($variant['text'] ?? '')),
            "# Ukázky\n\n" . trim($content->texts['examples']),
            "# Zadání\n\n" . trim($content->texts['assignment']),
            "# Shrnutí\n\n" . trim($content->texts['summary']),
        ]) . "\n";

        return new Response(200, $text, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function act(string $courseId, string $lessonId, string $action, Request $request): Response
    {
        [$lesson, $content] = $this->ready($courseId, $lessonId);
        $post = $request->post;
        $list = static fn (string $key): array => is_array($post[$key] ?? null) ? $post[$key] : [];

        [$tab, $notice] = match ($action) {
            'reading' => $this->reading($courseId, $lessonId, $content),
            'quiz' => $this->quiz($courseId, $lessonId, $content, $list('answers')),
            'checklist' => $this->checklist($courseId, $lessonId, $content, $list('items')),
            'hint' => $this->hint($courseId, $lessonId, $content),
            'environment' => $this->environment($post['environment'] ?? null),
            'test' => $this->test($courseId, $lessonId, $content),
            'test-cancel' => $this->cancelTest($courseId, $lessonId),
            'workspace' => $this->workspace($courseId, $lesson, $content, copy: false),
            'workspace-copy' => $this->workspace($courseId, $lesson, $content, copy: true),
            'complete' => $this->complete($courseId, $lessonId, $content, isset($post['checklist']), $list('items')),
            'skip' => $this->skip($courseId, $lessonId),
            default => throw new HttpError(404),
        };

        $query = http_build_query(array_filter(['tab' => $tab, 'notice' => $notice]));

        return new Response(303, '', ['Location' => "/courses/$courseId/lessons/$lessonId?$query"]);
    }

    /** @return array<string, mixed> empty when the lesson is the same on every system */
    private function variantData(LessonContent $content, bool $all): array
    {
        if ($content->variants === []) {
            return [];
        }
        $chosen = $this->repository->environment();
        $match = $chosen === null ? null : $this->environments->match($content->variants, $chosen);
        $shown = $all
            ? array_values(array_filter($content->variants, fn (array $v): bool => $v['ready']))
            : ($match === null ? [] : [$match]);

        return [
            'environments' => $this->environments->all(),
            'environment' => $chosen,
            'allVariants' => $all,
            'variants' => array_map(fn (array $variant): array => $variant + [
                'label' => $this->environments->describe($variant['for']),
                'html' => new Html($this->markdown->render($variant['text'])['html']),
            ], $shown),
        ];
    }

    /** @return array{string, string} */
    private function environment(mixed $id): array
    {
        if (!is_string($id) || $this->environments->profile($id) === null) {
            throw new HttpError(422);
        }
        $this->repository->setEnvironment($id);

        return ['theory', 'environment'];
    }

    /** @return array<string, mixed> */
    private function tabData(string $tab, string $courseId, string $lessonId, LessonContent $content): array
    {
        $html = fn (string $markdown): Html => new Html($this->markdown->render($markdown)['html']);

        switch ($tab) {
            case 'theory':
            case 'examples':
            case 'assignment':
                $rendered = $this->markdown->render($content->texts[$tab]);
                $data = ['html' => new Html($rendered['html']), 'headings' => $rendered['headings']];
                if ($tab === 'assignment' && $content->starterDir !== null) {
                    $relative = $this->workspaces->recorded($courseId, $lessonId);
                    $path = $relative === null ? null : $this->workspaces->displayPath($relative);
                    $data['workspacePath'] = $path;
                    $data['editorCommand'] = $path === null ? null : WorkspaceService::editorCommand($path);
                }
                return $data;
            case 'hints':
                $revealed = array_intersect_key(
                    $content->hints,
                    array_flip($this->repository->revealedHints($courseId, $lessonId)),
                );
                return [
                    'hints' => array_map($html, array_values($revealed)),
                    'hasMoreHints' => count($revealed) < count($content->hints),
                ];
            case 'tests':
                $history = $this->runs->history($courseId, $lessonId, 10, time());
                $latest = $history[0] ?? null;
                return [
                    'latest' => $latest,
                    'results' => $latest === null ? [] : $this->runs->results($latest['id']),
                    'history' => $history,
                    'runnerAlive' => $this->runs->isRunnerAlive(time()),
                    'hasWorkspace' => $this->workspaces->recorded($courseId, $lessonId) !== null,
                ];
            case 'quiz':
                return [
                    'attempt' => $this->repository->lastQuizAttempt($courseId, $lessonId, $content->contentVersion),
                ];
            default:
                return [
                    'checked' => $this->repository->checkedItems($courseId, $lessonId, $content->contentVersion),
                    'requirements' => $this->study->requirements($courseId, $lessonId, $content),
                    'summary' => $html($content->texts['summary']),
                ];
        }
    }

    /** @return array{LessonRow, LessonContent} */
    private function ready(string $courseId, string $lessonId): array
    {
        $lesson = $this->catalog->lesson($courseId, $lessonId);
        if ($lesson === null || $lesson['status'] !== 'ready') {
            throw new HttpError(404);
        }

        return [$lesson, $this->content($courseId, $lesson)];
    }

    /** @param LessonRow $lesson */
    private function content(string $courseId, array $lesson): LessonContent
    {
        $root = realpath($this->coursesDir . '/' . $courseId);
        $directory = $root === false ? null : SafePath::resolve($root, $lesson['content_path']);
        if ($directory === null) {
            throw new RuntimeException("Obsah lekce {$lesson['id']} v katalogu chybí na disku.");
        }

        return $this->reader->read($directory, $lesson['id']);
    }

    /** @return array{string, string} */
    private function reading(string $courseId, string $lessonId, LessonContent $content): array
    {
        $this->repository->markRead($courseId, $lessonId, $content->contentVersion);

        return ['theory', 'read'];
    }

    /**
     * @param array<mixed> $answers
     * @return array{string, string}
     */
    private function quiz(string $courseId, string $lessonId, LessonContent $content, array $answers): array
    {
        $this->study->submitQuiz($courseId, $lessonId, $content, $answers);

        return ['quiz', 'quiz'];
    }

    /**
     * @param array<mixed> $items
     * @return array{string, string}
     */
    private function checklist(string $courseId, string $lessonId, LessonContent $content, array $items): array
    {
        $this->study->saveChecklist($courseId, $lessonId, $content, $items);

        return ['completion', 'saved'];
    }

    /**
     * @param bool $withChecklist the button was pressed in the checklist form
     * @param array<mixed> $items
     * @return array{string, string}
     */
    private function complete(
        string $courseId,
        string $lessonId,
        LessonContent $content,
        bool $withChecklist,
        array $items,
    ): array {
        if ($withChecklist) {
            $this->study->saveChecklist($courseId, $lessonId, $content, $items);
        }

        return ['completion', $this->study->complete($courseId, $lessonId, $content) ? 'completed' : 'incomplete'];
    }

    /** @return array{string, string} */
    private function test(string $courseId, string $lessonId, LessonContent $content): array
    {
        if ($content->runnerProfile === null || $content->testSuiteVersion === null) {
            throw new HttpError(404);
        }
        $workspace = $this->workspaces->recorded($courseId, $lessonId);
        if ($workspace === null) {
            return ['tests', 'no-workspace'];
        }
        // Without a runner the check would only wait and fail; say so instead of queueing it.
        if (!$this->runs->isRunnerAlive(time())) {
            return ['tests', 'no-runner'];
        }
        $this->repository->touch($courseId, $lessonId);
        $this->runs->enqueue(
            $courseId,
            $lessonId,
            $workspace,
            $content->contentVersion,
            $content->testSuiteVersion,
            $content->runnerProfile,
            time(),
        );

        return ['tests', 'queued'];
    }

    /** @return array{string, string} */
    private function cancelTest(string $courseId, string $lessonId): array
    {
        $latest = $this->runs->history($courseId, $lessonId, 1, time())[0] ?? null;
        if ($latest !== null) {
            $this->runs->cancel($latest['id'], time());
        }

        return ['tests', 'cancelling'];
    }

    /** Polled by the page while a check is unfinished. */
    public function runStatus(string $runId): Response
    {
        $this->runs->history(null, null, 1, time());
        $run = $this->runs->find($runId) ?? throw new HttpError(404);

        return new Response(200, json_encode(['status' => $run['status']], JSON_THROW_ON_ERROR), [
            'Content-Type' => 'application/json',
            'Cache-Control' => 'no-store',
        ]);
    }

    /** @return array{string, null} */
    private function hint(string $courseId, string $lessonId, LessonContent $content): array
    {
        $this->study->revealNextHint($courseId, $lessonId, $content);

        return ['hints', null];
    }

    /**
     * @param LessonRow $lesson
     * @return array{string, string}
     */
    private function workspace(string $courseId, array $lesson, LessonContent $content, bool $copy): array
    {
        if ($content->starterDir === null) {
            throw new HttpError(404);
        }
        try {
            $arguments = [$courseId, $lesson['id'], $content->starterDir, $content->contentVersion];
            $copy ? $this->workspaces->createCopy(...$arguments) : $this->workspaces->prepare(...$arguments);
        } catch (RuntimeException $exception) {
            $this->logger->error($exception);

            return ['assignment', 'workspace-failed'];
        }
        $this->repository->touch($courseId, $lesson['id']);

        return ['assignment', $copy ? 'copied' : 'ready'];
    }

    /** @return array{string, string} */
    private function skip(string $courseId, string $lessonId): array
    {
        $this->repository->skip($courseId, $lessonId);

        return ['completion', 'skipped'];
    }
}
