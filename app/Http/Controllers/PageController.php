<?php

declare(strict_types=1);

namespace Pda\Http\Controllers;

use Latte\Runtime\Html;
use Pda\Http\Csrf;
use Pda\Http\HttpError;
use Pda\Http\Request;
use Pda\Http\Response;
use Pda\Http\View;
use Pda\Infrastructure\SafePath;
use Pda\Learning\Environments;
use Pda\Learning\LessonCatalog;
use Pda\Learning\LessonReader;
use Pda\Learning\MarkdownRenderer;
use Pda\Progress\ProgressRepository;
use Pda\Progress\StudyRepository;
use Pda\Testing\TestRunRepository;

/** @phpstan-import-type GroupRow from LessonCatalog */
final readonly class PageController
{
    /** The only course so far; the dashboard and practice pages refer to it. */
    public const RUNS_PER_PAGE = 50;
    private const MAIN_COURSE = 'web-development';

    public function __construct(
        private LessonCatalog $catalog,
        private ProgressRepository $progress,
        private StudyRepository $study,
        private TestRunRepository $runs,
        private View $view,
        private Environments $environments,
        private Csrf $csrf,
        private LessonReader $reader,
        private MarkdownRenderer $markdown,
        private string $courseDir,
    ) {
    }

    public function dashboard(): Response
    {
        $course = $this->requireCourse(self::MAIN_COURSE);
        $last = $this->study->lastOpened();
        $next = $last ?? $this->study->nextUp();

        return $this->view->render('dashboard.latte', [
            'continue' => $next === null ? null : $this->catalog->lesson($next['course_id'], $next['lesson_id']),
            'started' => $last !== null,
            'active' => 'dashboard',
            'environmentChosen' => $this->study->environment() !== null,
            'course' => $course,
            'counts' => $this->catalog->counts($course['id']),
            'states' => array_count_values($this->progress->states($course['id'])),
        ]);
    }

    public function settings(Request $request): Response
    {
        return $this->view->render('settings.latte', [
            'active' => 'settings',
            'environments' => $this->environments->all(),
            'environment' => $this->study->environment(),
            'saved' => ($request->query['saved'] ?? null) === '1',
            'token' => $this->csrf->token(),
        ]);
    }

    /**
     * Puts together the commands for the student's own server. It only shows them; the web part
     * is the one lesson 00.03 teaches, so there is a single place to keep it correct.
     */
    public function server(Request $request): Response
    {
        $system = $request->query['system'] ?? null;
        $system = is_string($system) && $this->environments->profile($system) !== null
            ? $system
            : $this->study->environment();
        $database = ($request->query['database'] ?? null) === '1';

        $steps = [];
        if ($system !== null) {
            $steps['Apache a PHP'] = $this->reader->read("{$this->courseDir}/setup/setup-003", 'setup-003')->variants;
            if ($database) {
                $lesson = $this->reader->read("{$this->courseDir}/setup/setup-007", 'setup-007');
                $steps['MariaDB (databáze)'] = $lesson->variants;
            }
        }

        return $this->view->render('server.latte', [
            'active' => 'server',
            'environments' => $this->environments->all(),
            'environment' => $system,
            'os' => $system === null ? null : $this->environments->profile($system)['os'] ?? null,
            'database' => $database,
            'steps' => array_map(function (array $variants) use ($system): ?array {
                $variant = $this->environments->match($variants, (string) $system);

                return $variant === null ? null : $variant + [
                    'html' => new Html($this->markdown->render($variant['text'])['html']),
                ];
            }, $steps),
        ]);
    }

    public function saveSettings(Request $request): Response
    {
        $id = $request->post['environment'] ?? null;
        if (!is_string($id) || $this->environments->profile($id) === null) {
            throw new HttpError(422);
        }
        $this->study->setEnvironment($id);

        return new Response(303, '', ['Location' => '/settings?saved=1']);
    }

    public function courses(): Response
    {
        return $this->view->render('courses/index.latte', [
            'active' => 'study',
            'courses' => $this->catalog->courses(),
        ]);
    }

    public function course(string $courseId): Response
    {
        $course = $this->requireCourse($courseId);

        return $this->groupList('study', $course['id'], ['setup', 'study'], $course['title']);
    }

    public function tests(Request $request): Response
    {
        $requested = $request->query['page'] ?? null;
        $page = is_string($requested) && ctype_digit($requested) ? max(1, min((int) $requested, 10_000)) : 1;
        // One run more than shown tells whether an older page exists.
        $history = $this->runs->history(null, null, self::RUNS_PER_PAGE + 1, time(), ($page - 1) * self::RUNS_PER_PAGE);
        $older = count($history) > self::RUNS_PER_PAGE;
        $history = array_slice($history, 0, self::RUNS_PER_PAGE);
        $lessons = [];
        foreach ($history as $run) {
            $lessons[$run['lesson_id']] ??= $this->catalog->lesson($run['course_id'], $run['lesson_id']);
        }

        return $this->view->render('testing/history.latte', [
            'active' => 'tests',
            'history' => $history,
            'lessons' => $lessons,
            'page' => $page,
            'older' => $older,
            'runnerAlive' => $this->runs->isRunnerAlive(time()),
        ]);
    }

    public function assignments(): Response
    {
        return $this->groupList('assignments', self::MAIN_COURSE, ['assignments'], 'Zakázky');
    }

    public function projects(): Response
    {
        return $this->groupList('projects', self::MAIN_COURSE, ['projects'], 'Velké projekty');
    }

    /** @param list<string> $stages */
    private function groupList(string $active, string $courseId, array $stages, string $title): Response
    {
        $course = $this->requireCourse($courseId);
        $groups = $this->catalog->groups($course['id'], $stages);

        return $this->view->render('courses/groups.latte', [
            'unsupported' => $this->withoutInstructions($course['id'], $groups),
            'active' => $active,
            'course' => $course,
            'title' => $title,
            'groups' => $groups,
            'states' => $this->progress->states($course['id']),
        ]);
    }

    /**
     * Ready lessons that give instructions per system but none for the chosen one.
     *
     * @param list<GroupRow> $groups
     * @return array<string, true> by lesson ID
     */
    private function withoutInstructions(string $courseId, array $groups): array
    {
        $chosen = $this->study->environment();
        $missing = [];
        $root = realpath(dirname($this->courseDir) . '/' . $courseId);
        $lessons = $chosen === null || $root === false ? [] : array_merge(...array_column($groups, 'lessons'));
        foreach ($lessons as $lesson) {
            $directory = $lesson['status'] === 'ready' ? SafePath::resolve($root, $lesson['content_path']) : null;
            if (
                $directory !== null
                && $this->environments->lacks($this->reader->read($directory, $lesson['id'])->variants, $chosen)
            ) {
                $missing[$lesson['id']] = true;
            }
        }

        return $missing;
    }

    /** @return array{id: string, title: string} */
    private function requireCourse(string $courseId): array
    {
        return $this->catalog->course($courseId) ?? throw new HttpError(404);
    }
}
