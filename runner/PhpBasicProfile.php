<?php

declare(strict_types=1);

namespace Pda\Runner;

use Closure;
use Dom\Element;
use Dom\HTMLDocument;
use PhpToken;

/**
 * Judges a plain PHP page. The student's code only produces output inside the sandbox; every
 * verdict is reached here, outside of it, so nothing the code prints can claim success.
 *
 * @phpstan-import-type TestCaseSpec from \Pda\Testing\Suite
 * @phpstan-type CaseResult array{id: string, status: string, durationMs: int, expected: string, actual: string}
 * @phpstan-type Report array{outcome: string, message: string, cases: list<CaseResult>}
 */
final class PhpBasicProfile
{
    private ?Execution $page = null;
    private float $deadline = 0.0;

    /** @param float $maxSeconds for the whole check; every container also has its own limit */
    public function __construct(private readonly Sandbox $sandbox, private readonly float $maxSeconds = 180.0)
    {
    }

    /**
     * @param list<TestCaseSpec> $cases
     * @param Closure(): bool $isCancelled
     * @return Report
     */
    public function check(string $sourceDir, string $entrypoint, array $cases, Closure $isCancelled): array
    {
        $this->page = null;
        $this->deadline = microtime(true) + $this->maxSeconds;
        // Prove the environment works before judging anything with it.
        $probe = $this->sandbox->run($sourceDir, ['-r', 'echo "ready";'], $isCancelled);
        if ($probe->cancelled) {
            return ['outcome' => 'cancelled', 'message' => '', 'cases' => []];
        }
        if ($probe->stdout !== 'ready') {
            throw new SandboxFailure('Testovací kontejner neodpovídá. ' . trim($probe->stderr));
        }

        $results = [];
        $outcome = 'checked';
        $message = '';
        $broken = !is_file("$sourceDir/$entrypoint")
            ? "V pracovní složce chybí soubor $entrypoint."
            : null;
        foreach ($cases as $case) {
            $started = hrtime(true);
            $result = ['status' => 'skip', 'expected' => '', 'actual' => ''];
            if ($broken !== null && $outcome === 'checked') {
                $result = $results === [] ? $this->fail('', $broken) : $result;
            } elseif ($outcome === 'checked') {
                try {
                    $result = $this->run($case, $sourceDir, $entrypoint, $isCancelled);
                } catch (Interrupted $interrupted) {
                    [$outcome, $message] = [$interrupted->outcome, $interrupted->getMessage()];
                }
            }
            // Without a syntactically valid file the other checks have nothing to say.
            if ($case['check'] === 'lint' && $result['status'] === 'fail') {
                $broken = $result['actual'];
            }
            $results[] = [
                'id' => $case['id'],
                'durationMs' => (int) ((hrtime(true) - $started) / 1e6),
            ] + $result;
        }

        return ['outcome' => $outcome, 'message' => $message, 'cases' => $outcome === 'cancelled' ? [] : $results];
    }

    /**
     * @param TestCaseSpec $case
     * @param Closure(): bool $isCancelled
     * @return array{status: string, expected: string, actual: string}
     */
    private function run(array $case, string $sourceDir, string $entrypoint, Closure $isCancelled): array
    {
        $params = $case['params'];
        $source = (string) file_get_contents("$sourceDir/$entrypoint");

        switch ($case['check']) {
            case 'lint':
                $lint = $this->execute($sourceDir, ['-l', $entrypoint], $isCancelled);

                return $lint->exitCode === 0
                    ? $this->pass()
                    : $this->fail('Soubor bez syntaktické chyby', $this->clean($lint->stderr . $lint->stdout));
            case 'has-comment':
                foreach (PhpToken::tokenize($source) as $token) {
                    if ($token->is([T_COMMENT, T_DOC_COMMENT]) && !str_contains($token->text, $params['placeholder'])) {
                        return $this->pass();
                    }
                }

                return $this->fail('Vlastní komentář v PHP části', 'Žádný jsem nenašel');
            case 'variable-controls':
            case 'title-controls':
                return $this->variableControls($params, $source, $sourceDir, $entrypoint, $isCancelled);
            case 'page-with':
                return $this->pageWith($params, $source, $sourceDir, $entrypoint, $isCancelled);
            case 'function-returns':
                return $this->functionReturns($params, $sourceDir, $entrypoint, $isCancelled);
        }

        $page = $this->page ??= $this->execute($sourceDir, [$entrypoint], $isCancelled);
        if ($case['check'] === 'runs-cleanly') {
            return $page->exitCode === 0 && trim($page->stderr) === ''
                ? $this->pass()
                : $this->fail('Žádná chyba ani varování', $this->clean($page->stderr ?: "Kód {$page->exitCode}"));
        }

        $document = $this->parse($page->stdout);
        $element = $document->getElementById($params['element']);
        if ($element === null) {
            return $this->fail("Prvek s id=\"{$params['element']}\"", 'Na stránce chybí');
        }
        $text = trim((string) $element->textContent);

        return match ($case['check']) {
            'element-filled' => $text !== '' && !str_starts_with($text, $params['placeholder'])
                ? $this->pass()
                : $this->fail('Vlastní text', $text === '' ? 'Prvek je prázdný' : $text),
            'element-contains' => str_contains($text, $params['text'])
                ? $this->pass()
                : $this->fail("Text obsahující {$params['text']}", $text),
            'title-equals' => trim($document->title) === $text && $text !== ''
                ? $this->pass()
                : $this->fail($text, trim($document->title)),
            default => throw new SandboxFailure("Runner neumí kontrolu {$case['check']}."),
        };
    }

    /**
     * Replaces the literal assigned to the variable with an unpredictable hostile value and
     * expects exactly that text in the element: proves the page is driven by the variable and
     * that the value is escaped.
     *
     * @param array<string, mixed> $params
     * @param Closure(): bool $isCancelled
     * @return array{status: string, expected: string, actual: string}
     */
    private function variableControls(
        array $params,
        string $source,
        string $sourceDir,
        string $entrypoint,
        Closure $isCancelled,
    ): array {
        $value = 'Zkouška <b>&amp;</b> "' . bin2hex(random_bytes(4)) . '\'';
        $changed = $this->assign($source, $params['variable'], $value);
        if ($changed === null) {
            return $this->fail("\${$params['variable']} = '…';", 'Takové přiřazení textu v uvozovkách jsem nenašel');
        }
        $page = $this->executeVariant($sourceDir, [$entrypoint => $changed], [$entrypoint], $isCancelled);

        // Without an element the value belongs into the title of the page.
        $document = $this->parse($page->stdout);
        $element = isset($params['element']) ? $document->getElementById($params['element']) : null;
        $text = isset($params['element']) ? trim((string) $element?->textContent) : trim($document->title);

        // Unescaped, the tags and the entity of the value would not survive as text.
        if ($text === $value) {
            return $this->pass();
        }

        return $this->fail($value, $element === null ? ($text ?: 'Prvek chybí') : $this->inner($element));
    }

    /**
     * Runs the page with other values in its variables or other files beside it and expects
     * the given text in the element.
     *
     * @param array<string, mixed> $params
     * @param Closure(): bool $isCancelled
     * @return array{status: string, expected: string, actual: string}
     */
    private function pageWith(
        array $params,
        string $source,
        string $sourceDir,
        string $entrypoint,
        Closure $isCancelled,
    ): array {
        $files = $params['files'];
        foreach ($params['set'] as $name => $value) {
            $source = $this->assign($source, (string) $name, $value);
            if ($source === null) {
                return $this->fail("\$$name = …;", 'Takové přiřazení hodnoty jsem nenašel');
            }
        }
        if ($params['set'] !== []) {
            $files[$entrypoint] = $source;
        }
        $page = $this->executeVariant($sourceDir, $files, [$entrypoint], $isCancelled);

        $element = $this->parse($page->stdout)->getElementById($params['element']);
        $text = $element === null ? null : trim((string) $element->textContent);

        return $text === $params['equals']
            ? $this->pass()
            : $this->fail($params['equals'], $text ?? ($this->clean($page->stderr) ?: 'Prvek chybí'));
    }

    /**
     * Calls the student's function inside the sandbox and compares what it returns. The marker
     * separates the answer from whatever the file itself prints.
     *
     * @param array<string, mixed> $params
     * @param Closure(): bool $isCancelled
     * @return array{status: string, expected: string, actual: string}
     */
    private function functionReturns(array $params, string $sourceDir, string $entrypoint, Closure $isCancelled): array
    {
        $function = $params['function'];
        $marker = 'pda-' . bin2hex(random_bytes(8));
        $code = 'ob_start(); require ' . var_export('./' . ($params['file'] ?? $entrypoint), true) . '; ob_end_clean();'
            . 'if (!function_exists(' . var_export($function, true) . ')) { exit; }'
            . "\$result = $function(..." . var_export($params['args'], true) . ');'
            . 'echo ' . var_export($marker, true) . ', json_encode([$result], JSON_PRESERVE_ZERO_FRACTION'
            . ' | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);';
        $execution = $this->execute($sourceDir, ['-r', $code], $isCancelled);

        $expected = (string) json_encode(
            [$params['returns']],
            JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
        $position = strrpos($execution->stdout, $marker);
        $actual = $position === false ? null : substr($execution->stdout, $position + strlen($marker));
        if ($execution->exitCode === 0 && $actual === $expected) {
            return $this->pass();
        }

        return $this->fail(
            "$function() vrátí " . substr($expected, 1, -1),
            $actual !== null ? substr($actual, 1, -1)
                : ($this->clean($execution->stderr) ?: "Funkci $function() jsem nenašel"),
        );
    }

    /**
     * The source with another literal in the first `$name = literal;`, or null when there is none.
     */
    private function assign(string $source, string $name, mixed $value): ?string
    {
        $tokens = PhpToken::tokenize($source);
        $code = array_values(array_filter(
            $tokens,
            static fn (PhpToken $t): bool => !$t->is([T_WHITESPACE, T_COMMENT, T_DOC_COMMENT]),
        ));
        foreach ($code as $i => $token) {
            if ($token->text !== "\$$name" || ($code[$i + 1]->text ?? '') !== '=') {
                continue;
            }
            $sign = ($code[$i + 2]->text ?? '') === '-' ? 1 : 0;
            $literal = $code[$i + 2 + $sign] ?? null;
            $isLiteral = $literal !== null && ($literal->is([T_CONSTANT_ENCAPSED_STRING, T_LNUMBER, T_DNUMBER])
                || in_array(strtolower($literal->text), ['true', 'false', 'null'], true));
            if (!$isLiteral || ($code[$i + 3 + $sign]->text ?? '') !== ';') {
                continue;
            }
            if ($sign === 1) {
                $code[$i + 2]->text = '';
            }
            $literal->text = var_export($value, true);

            return implode('', array_column($tokens, 'text'));
        }

        return null;
    }

    /**
     * Runs a separate copy with some files replaced; the snapshot stays as the student wrote it.
     *
     * @param array<string, ?string> $files new contents by path; null removes the file
     * @param list<string> $arguments
     * @param Closure(): bool $isCancelled
     */
    private function executeVariant(string $sourceDir, array $files, array $arguments, Closure $isCancelled): Execution
    {
        $variant = $sourceDir . '-variant';
        Files::delete($variant);
        (new Snapshot())->copy($sourceDir, $variant);
        try {
            foreach ($files as $path => $contents) {
                $target = "$variant/$path";
                if ($contents === null) {
                    if (is_file($target)) {
                        unlink($target);
                    }
                    continue;
                }
                if (!is_dir(dirname($target))) {
                    mkdir(dirname($target), 0o755, true);
                }
                file_put_contents($target, $contents);
                chmod($target, 0o644);
            }

            return $this->execute($variant, $arguments, $isCancelled);
        } finally {
            Files::delete($variant);
        }
    }

    /**
     * @param list<string> $arguments
     * @param Closure(): bool $isCancelled
     */
    private function execute(string $sourceDir, array $arguments, Closure $isCancelled): Execution
    {
        if (microtime(true) > $this->deadline) {
            throw new Interrupted('timeout', 'Celá kontrola trvala příliš dlouho, proto byla ukončena.');
        }
        $execution = $this->sandbox->run($sourceDir, $arguments, $isCancelled);
        if ($execution->cancelled) {
            throw new Interrupted('cancelled', 'Zrušeno.');
        }
        if ($execution->timedOut) {
            throw new Interrupted('timeout', 'Kód neskončil včas. Nemáte v něm nekonečný cyklus?');
        }
        if ($execution->outputExceeded) {
            throw new Interrupted('timeout', 'Kód vypsal víc než 256 KB, proto byl ukončen.');
        }

        return $execution;
    }

    private function parse(string $html): HTMLDocument
    {
        return HTMLDocument::createFromString($html, LIBXML_NOERROR, 'UTF-8');
    }

    private function inner(Element $element): string
    {
        return trim($element->innerHTML);
    }

    private function clean(string $output): string
    {
        return trim(str_replace('/work/', '', $output));
    }

    /** @return array{status: string, expected: string, actual: string} */
    private function pass(): array
    {
        return ['status' => 'pass', 'expected' => '', 'actual' => ''];
    }

    /** @return array{status: string, expected: string, actual: string} */
    private function fail(string $expected, string $actual): array
    {
        return [
            'status' => 'fail',
            'expected' => mb_substr($expected, 0, 500),
            'actual' => mb_substr($actual, 0, 1500),
        ];
    }
}
