<?php

declare(strict_types=1);

// End-to-end check of an installed academy: real HTTP, real runner, real containers.
// Run it only against a throwaway installation; it writes progress and workspace files.
// Usage: php tests/E2E/run.php <installation directory>

use Pda\Installer\Settings;
use Pda\Tests\Support\PassingPage;

require dirname(__DIR__, 2) . '/installer/common/Settings.php';
require dirname(__DIR__) . '/Support/PassingPage.php';

$root = $argv[1] ?? dirname(__DIR__, 2);
$settings = new Settings("$root/.env");
$base = 'http://127.0.0.1:' . $settings->port();
$lesson = "$base/courses/web-development/lessons/web-001";
$file = $settings->value('PDA_WORKSPACE_DIR') . '/web-development/web-001/index.php';

$request = static function (string $url, ?array $post = null): string {
    $context = stream_context_create(['http' => [
        'method' => $post === null ? 'GET' : 'POST',
        'header' => $post === null ? '' : 'Content-Type: application/x-www-form-urlencoded',
        'content' => $post === null ? '' : http_build_query($post),
        'follow_location' => 1,
        'timeout' => 20,
    ]]);
    $body = file_get_contents($url, false, $context);
    if ($body === false) {
        throw new RuntimeException("Request failed: $url");
    }

    return $body;
};
$expect = static function (bool $condition, string $what): void {
    if (!$condition) {
        throw new RuntimeException("FAILED: $what");
    }
    echo "ok: $what\n";
};

preg_match('/name="token" value="([0-9a-f]{64})"/', $request($lesson), $match);
$token = ['token' => $match[1] ?? ''];
$check = static function () use ($request, $lesson, $base, $token): array {
    $page = $request("$lesson/test", $token);
    if (preg_match('#data-run-status="/api/v1/test-runs/([0-9a-f]{32})"#', $page, $run) !== 1) {
        throw new RuntimeException('No run was created.');
    }
    for ($i = 0; $i < 120; $i++) {
        $status = json_decode($request("$base/api/v1/test-runs/{$run[1]}"), true)['status'];
        if (!in_array($status, ['queued', 'running'], true)) {
            return [$status, $request("$lesson?tab=tests")];
        }
        sleep(1);
    }
    throw new RuntimeException('The run never finished.');
};

$request("$lesson/workspace", $token);
$expect(is_file($file), 'workspace created on the host');
sleep(2);

[$status] = $check();
$expect($status === 'failed', "untouched starter fails ($status)");

$expect(file_put_contents($file, PassingPage::CODE) !== false, 'student can write the workspace file');
[$status, $page] = $check();
$expect($status === 'passed', "correct solution passes ($status)\n" . ($status === 'passed' ? '' : strip_tags($page)));
$expect(file_get_contents($file) === PassingPage::CODE, 'the check left the work untouched');

file_put_contents($file, '<?php while (true) {}');
[$status] = $check();
$expect($status === 'timeout', "endless loop ends as timeout ($status)");

file_put_contents($file, '<?php $a = ');
[$status] = $check();
$expect($status === 'failed', "syntax error fails ($status)");

$expect(trim((string) shell_exec('docker ps --all --quiet --filter label=pda.runner')) === '', 'no containers left');
