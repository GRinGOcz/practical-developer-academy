<?php

declare(strict_types=1);

// Runs the checks of one lesson in the real sandbox container, without the application.
// Usage: php .claude/skills/nova-lekce/check.php <lesson directory> [directory with changed files]
// Without the second argument the untouched starter is checked. Exit code 0: all required cases passed.

use Pda\Learning\LessonReader;
use Pda\Runner\DockerSandbox;
use Pda\Runner\Files;
use Pda\Runner\PhpBasicProfile;
use Pda\Runner\Snapshot;

require dirname(__DIR__, 3) . '/runner/autoload.php';

$lesson = realpath($argv[1] ?? '');
if ($lesson === false) {
    fwrite(STDERR, "Použití: php check.php <složka lekce> [složka se změněnými soubory]\n");
    exit(2);
}
$manifest = json_decode((string) file_get_contents("$lesson/lesson.json"), true, 16, JSON_THROW_ON_ERROR);
$content = (new LessonReader())->read($lesson, $manifest['id']);
if ($content->testCases === [] || $content->starterDir === null) {
    fwrite(STDERR, "Lekce nemá automatickou kontrolu.\n");
    exit(2);
}

$work = sys_get_temp_dir() . '/pda-check-' . bin2hex(random_bytes(6));
mkdir("$work/out", 0o755, true);
(new Snapshot())->copy($content->starterDir, "$work/source");
foreach (isset($argv[2]) ? glob(rtrim($argv[2], '/') . '/*') ?: [] : [] as $file) {
    copy($file, "$work/source/" . basename($file));
}
// The container runs as an unprivileged user and must be able to read the files.
chmod($work, 0o755);
chmod("$work/source", 0o755);
foreach (glob("$work/source/*") ?: [] as $file) {
    chmod($file, is_dir($file) ? 0o755 : 0o644);
}

try {
    $report = (new PhpBasicProfile(new DockerSandbox("$work/out", 'skill-check')))
        ->check("$work/source", (string) $content->entrypoint, $content->testCases, static fn (): bool => false);
} finally {
    Files::delete($work);
}

$required = array_column($content->testCases, 'required', 'id');
$passed = $report['outcome'] === 'checked';
foreach ($report['cases'] as $case) {
    printf("%-5s %s %s\n", $case['status'], $case['id'], $case['status'] === 'fail' ? "| {$case['actual']}" : '');
    $passed = $passed && (!$required[$case['id']] || $case['status'] === 'pass');
}
echo $report['outcome'], ' ', $report['message'], "\n", $passed ? "PROŠLO\n" : "NEPROŠLO\n";
exit($passed ? 0 : 1);
