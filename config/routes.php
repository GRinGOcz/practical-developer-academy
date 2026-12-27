<?php

declare(strict_types=1);

use Pda\Http\Controllers\PageController;
use Pda\Http\Response;
use Pda\Http\Router;

return static function (Router $router, PageController $pages): void {
    $router->get('/', fn (): Response => $pages->dashboard());
    $router->get('/courses', fn (): Response => $pages->courses());
    $router->get('/courses/{courseId}', fn (array $p): Response => $pages->course($p['courseId']));
    $router->get(
        '/courses/{courseId}/lessons/{lessonId}',
        fn (array $p): Response => $pages->lesson($p['courseId'], $p['lessonId']),
    );
    $router->get('/assignments', fn (): Response => $pages->assignments());
    $router->get('/projects', fn (): Response => $pages->projects());
    $router->get('/health', fn (): Response => new Response(
        200,
        "ok\n",
        ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'no-store'],
    ));
};
