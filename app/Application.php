<?php

declare(strict_types=1);

namespace Pda;

use Pda\Http\Controllers\LessonController;
use Pda\Http\Controllers\PageController;
use Pda\Http\Csrf;
use Pda\Http\Kernel;
use Pda\Http\Router;
use Pda\Http\View;
use Pda\Infrastructure\Config;
use Pda\Infrastructure\Database;
use Pda\Infrastructure\Logger;
use Pda\Learning\LessonCatalog;
use Pda\Learning\LessonReader;
use Pda\Learning\MarkdownRenderer;
use Pda\Progress\ProgressRepository;
use Pda\Progress\StudyRepository;
use Pda\Progress\StudyService;
use Pda\Workspace\WorkspaceService;

/** Composition root of the web application. */
final class Application
{
    public static function kernel(Config $config): Kernel
    {
        $pdo = Database::open($config->databasePath);
        $view = new View($config->rootDir . '/templates', $config->cacheDir . '/latte', $config->isDevelopment);
        $logger = new Logger($config->logPath);
        $csrf = new Csrf(dirname($config->databasePath) . '/csrf.key');
        $catalog = new LessonCatalog($pdo);
        $study = new StudyRepository($pdo);
        $router = new Router($csrf->verify(...));
        $pages = new PageController($catalog, new ProgressRepository($pdo), $study, $view);
        $lessons = new LessonController(
            $catalog,
            new LessonReader(),
            new MarkdownRenderer(),
            $study,
            new StudyService($study),
            new WorkspaceService($pdo, $config->workspaceDir, $config->workspaceDisplayDir),
            $view,
            $csrf,
            $logger,
            $config->rootDir . '/courses',
        );
        (require $config->rootDir . '/config/routes.php')($router, $pages, $lessons);

        return new Kernel($router, $view, $logger);
    }
}
