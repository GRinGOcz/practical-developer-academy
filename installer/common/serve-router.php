<?php

declare(strict_types=1);

// Router of the practice server (pda serve). Without it PHP answers a missing page with
// index.html and status 200, which hides the very mistake a beginner needs to see.

$root = (string) $_SERVER['DOCUMENT_ROOT'];
$path = $root . rawurldecode((string) parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH));
// Hidden files such as .env hold secrets and are never sent.
$hidden = preg_match('#(^|[/\\\\])\.#', substr($path, strlen($root))) === 1;
if (!$hidden && (is_file($path) || (is_dir($path) && (is_file("$path/index.php") || is_file("$path/index.html"))))) {
    return false;
}
http_response_code(404);
// PHP does not log what a router answers itself; write the line the lesson tells the student to find.
error_log(sprintf(
    '%s:%d [404]: %s %s',
    $_SERVER['REMOTE_ADDR'],
    $_SERVER['REMOTE_PORT'],
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI'],
));
header('Content-Type: text/plain; charset=UTF-8');
echo "404: stránka nenalezena\n";
