<?php

declare(strict_types=1);

namespace Pda\Http\Controllers;

use Pda\Http\HttpError;
use Pda\Http\Response;
use Pda\Http\View;
use Pda\Learning\LessonCatalog;
use Pda\Progress\ProgressRepository;
use Pda\Progress\StudyRepository;
use Pda\Testing\TestRunRepository;

final readonly class PageController
{
    /** The only course so far; the dashboard and practice pages refer to it. */
    private const MAIN_COURSE = 'web-development';

    public function __construct(
        private LessonCatalog $catalog,
        private ProgressRepository $progress,
        private StudyRepository $study,
        private TestRunRepository $runs,
        private View $view,
    ) {
    }

    public function dashboard(): Response
    {
        $course = $this->requireCourse(self::MAIN_COURSE);
        $last = $this->study->lastOpened();

        return $this->view->render('dashboard.latte', [
            'continue' => $last === null ? null : $this->catalog->lesson($last['course_id'], $last['lesson_id']),
            'active' => 'dashboard',
            'course' => $course,
            'counts' => $this->catalog->counts($course['id']),
            'states' => array_count_values($this->progress->states($course['id'])),
        ]);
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

    public function tests(): Response
    {
        $history = $this->runs->history(null, null, 50, time());
        $lessons = [];
        foreach ($history as $run) {
            $lessons[$run['lesson_id']] ??= $this->catalog->lesson($run['course_id'], $run['lesson_id']);
        }

        return $this->view->render('testing/history.latte', [
            'active' => 'tests',
            'history' => $history,
            'lessons' => $lessons,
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

        return $this->view->render('courses/groups.latte', [
            'active' => $active,
            'course' => $course,
            'title' => $title,
            'groups' => $this->catalog->groups($course['id'], $stages),
            'states' => $this->progress->states($course['id']),
        ]);
    }

    /** @return array{id: string, title: string} */
    private function requireCourse(string $courseId): array
    {
        return $this->catalog->course($courseId) ?? throw new HttpError(404);
    }
}
