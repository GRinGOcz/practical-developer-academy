<?php

declare(strict_types=1);

namespace Pda;

use Pda\Http\Controllers\PageController;
use Pda\Http\Kernel;
use Pda\Http\Router;
use Pda\Http\View;
use Pda\Infrastructure\Config;
use Pda\Infrastructure\Database;
use Pda\Infrastructure\Logger;
use Pda\Learning\LessonCatalog;
use Pda\Progress\ProgressRepository;

/** Composition root of the web application. */
final class Application
{
    public static function kernel(Config $config): Kernel
    {
        $pdo = Database::open($config->databasePath);
        $view = new View($config->rootDir . '/templates', $config->cacheDir . '/latte', $config->isDevelopment);
        $router = new Router();
        $pages = new PageController(new LessonCatalog($pdo), new ProgressRepository($pdo), $view);
        (require $config->rootDir . '/config/routes.php')($router, $pages);

        return new Kernel($router, $view, new Logger($config->logPath));
    }
}
