<?php

declare(strict_types=1);

use Pda\Http\Controllers\LessonController;
use Pda\Http\Controllers\PageController;
use Pda\Http\Request;
use Pda\Http\Response;
use Pda\Http\Router;

return static function (Router $router, PageController $pages, LessonController $lessons): void {
    $router->get('/', fn (): Response => $pages->dashboard());
    $router->get('/courses', fn (): Response => $pages->courses());
    $router->get('/courses/{courseId}', fn (array $p): Response => $pages->course($p['courseId']));
    $router->get(
        '/courses/{courseId}/lessons/{lessonId}',
        fn (array $p, Request $r): Response => $lessons->show($p['courseId'], $p['lessonId'], $r),
    );
    $router->get(
        '/courses/{courseId}/lessons/{lessonId}/markdown',
        fn (array $p): Response => $lessons->markdown($p['courseId'], $p['lessonId']),
    );
    $router->post(
        '/courses/{courseId}/lessons/{lessonId}/{action}',
        fn (array $p, Request $r): Response => $lessons->act($p['courseId'], $p['lessonId'], $p['action'], $r),
    );
    $router->get('/server', fn (array $p, Request $r): Response => $pages->server($r));
    $router->get('/settings', fn (array $p, Request $r): Response => $pages->settings($r));
    $router->post('/settings', fn (array $p, Request $r): Response => $pages->saveSettings($r));
    $router->get('/tests', fn (array $p, Request $r): Response => $pages->tests($r));
    $router->get('/api/v1/test-runs/{runId}', fn (array $p): Response => $lessons->runStatus($p['runId']));
    $router->get('/assignments', fn (): Response => $pages->assignments());
    $router->get('/projects', fn (): Response => $pages->projects());
    $router->get('/health', fn (): Response => new Response(
        200,
        "ok\n",
        ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'no-store'],
    ));
};
