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
use Pda\Learning\Environments;
use Pda\Learning\LessonCatalog;
use Pda\Learning\LessonReader;
use Pda\Learning\MarkdownRenderer;
use Pda\Progress\ProgressRepository;
use Pda\Progress\StudyRepository;
use Pda\Progress\StudyService;
use Pda\Testing\RunnerApi;
use Pda\Testing\TestRunRepository;
use Pda\Workspace\WorkspaceService;

/** Composition root of the web application. */
final class Application
{
    public static function kernel(Config $config): Kernel
    {
        $pdo = Database::open($config->databasePath);
        $view = new View(
            $config->rootDir . '/templates',
            $config->cacheDir . '/latte',
            $config->isDevelopment,
            $config->timezone,
        );
        $logger = new Logger($config->logPath);
        $csrf = new Csrf(dirname($config->databasePath) . '/csrf.key');
        $catalog = new LessonCatalog($pdo);
        $study = new StudyRepository($pdo);
        $runs = new TestRunRepository($pdo);
        $environments = new Environments($config->rootDir . '/courses/environments.json');
        $reader = new LessonReader($environments);
        $router = new Router($csrf->verify(...));
        $pages = new PageController(
            $catalog,
            new ProgressRepository($pdo),
            $study,
            $runs,
            $view,
            $environments,
            $csrf,
            $reader,
            new MarkdownRenderer(),
            $config->rootDir . '/courses/web-development',
        );
        $lessons = new LessonController(
            $catalog,
            $reader,
            new MarkdownRenderer(),
            $study,
            new StudyService($study, $runs),
            $runs,
            new WorkspaceService($pdo, $config->workspaceDir, $config->workspaceDisplayDir),
            $view,
            $csrf,
            $logger,
            $environments,
            $config->rootDir . '/courses',
        );
        (require $config->rootDir . '/config/routes.php')($router, $pages, $lessons);
        $api = new RunnerApi($runs, $catalog, $reader, $config->rootDir . '/courses', $config->runnerToken);

        return new Kernel($router, $view, $logger, $api);
    }
}
