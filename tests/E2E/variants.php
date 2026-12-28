<?php

declare(strict_types=1);

// Runs the read-only commands of lesson 00.02 on this computer, so a variant can be marked "ready"
// only after they worked. Lessons that install things are tried by the Lessons workflow instead. Usage: php tests/E2E/variants.php windows|macos

$system = $argv[1] ?? '';
if (!in_array($system, ['windows', 'macos'], true)) {
    exit("Usage: php tests/E2E/variants.php windows|macos\n");
}
$failed = 0;
foreach (glob(dirname(__DIR__, 2) . "/courses/web-development/setup/setup-002/variants/$system.md") ?: [] as $file) {
    preg_match_all('/^```(?:sh|powershell)\r?\n(.*?)^```/ms', (string) file_get_contents($file), $blocks);
    foreach ($blocks[1] as $block) {
        foreach (array_filter(array_map(trim(...), explode("\n", $block))) as $command) {
            echo "\n> $command\n";
            $shell = $system === 'windows'
                ? ['powershell', '-NoProfile', '-NonInteractive', '-Command', "\$ErrorActionPreference='Stop'; $command"]
                : ['sh', '-c', $command];
            $process = proc_open($shell, [1 => STDOUT, 2 => STDOUT], $pipes);
            $exit = $process === false ? 127 : proc_close($process);
            // Looking for a program that is not installed is a valid answer, not a broken command.
            if ($exit !== 0 && !preg_match('/^(command -v|Get-Command) /', $command)) {
                // An annotation is readable without logging in to GitHub.
                echo "::error title=Lesson command::$command (exit code $exit)\n";
                $failed++;
            }
        }
    }
}
exit($failed === 0 ? 0 : 1);
