<?php

declare(strict_types=1);

use Pda\Application;
use Pda\Http\Request;
use Pda\Infrastructure\Logger;

// PHP's built-in development server: let it serve existing assets itself.
if (PHP_SAPI === 'cli-server') {
    $asset = realpath(__DIR__ . rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)));
    if ($asset !== false && str_starts_with($asset, __DIR__ . DIRECTORY_SEPARATOR . 'assets') && is_file($asset)) {
        return false;
    }
}

require dirname(__DIR__) . '/vendor/autoload.php';

date_default_timezone_set('UTC');
ini_set('display_errors', '0');

try {
    $config = require dirname(__DIR__) . '/config/app.php';
    // Only the runner API reads a raw body; anything longer than its limit is refused there.
    $body = str_starts_with((string) ($_SERVER['REQUEST_URI'] ?? ''), '/internal/')
        ? (string) file_get_contents('php://input', length: 600_000)
        : '';
    $request = Request::fromServer($_SERVER, $_GET, $_POST, $body);
    Application::kernel($config)->handle($request)->send($request->method !== 'HEAD');
} catch (Throwable $exception) {
    // Configuration or database is unusable; there is nothing to render a page with.
    (new Logger('php://stderr'))->error($exception);
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "Aplikaci se nepodařilo spustit. Spusťte diagnostiku (php bin/diagnostics) a zkontrolujte log.\n";
}
