<?php

declare(strict_types=1);

namespace Pda\Testing;

use JsonException;

/**
 * The checks of one lesson, read from its cases file. A lesson chooses checks from a fixed
 * list and fills in their parameters; it cannot supply commands or code.
 *
 * @phpstan-type TestCaseSpec array{id: string, label: string, required: bool, check: string,
 *     params: array<string, mixed>, feedback: string}
 */
final class Suite
{
    /** check name => required text parameters; some checks take further values, see extras() */
    public const CHECKS = [
        'lint' => [],
        'runs-cleanly' => [],
        'element-filled' => ['element', 'placeholder'],
        'element-contains' => ['element', 'text'],
        'title-equals' => ['element'],
        'variable-controls' => ['variable', 'element'],
        'title-controls' => ['variable'],
        'has-comment' => ['placeholder'],
        'page-with' => ['element', 'equals'],
        'function-returns' => ['function'],
    ];

    private const NAME = '/^[a-zA-Z_]\w*$/D';
    /** A file inside the workspace: portable names only, so nothing can point outside it. */
    private const FILE = '#^[A-Za-z0-9_-][A-Za-z0-9._-]*(/[A-Za-z0-9_-][A-Za-z0-9._-]*)*$#D';

    /**
     * Identifies the checks themselves, so that the application can tell that the runner judged
     * by the same ones even when nobody raised the suite version.
     *
     * @param list<TestCaseSpec> $cases
     */
    public static function digest(array $cases): string
    {
        return hash('sha256', json_encode($cases, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));
    }

    /**
     * @return list<TestCaseSpec>
     * @throws InvalidSuite
     */
    public static function parse(string $json): array
    {
        try {
            $data = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidSuite('neplatný JSON: ' . $exception->getMessage());
        }
        $items = is_array($data) ? ($data['cases'] ?? null) : null;
        if (!is_array($items) || !array_is_list($items) || $items === [] || count($items) > 50) {
            throw new InvalidSuite('"cases" musí být seznam 1 až 50 scénářů.');
        }

        $cases = [];
        $required = 0;
        foreach ($items as $item) {
            $id = is_array($item) ? ($item['id'] ?? null) : null;
            if (!is_string($id) || preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/D', $id) !== 1 || isset($cases[$id])) {
                throw new InvalidSuite('každý scénář potřebuje jedinečné "id".');
            }
            $check = $item['check'] ?? null;
            if (!is_string($check) || !isset(self::CHECKS[$check])) {
                throw new InvalidSuite("$id: neznámá kontrola.");
            }
            $params = [];
            foreach (self::CHECKS[$check] as $name) {
                $value = $item[$name] ?? null;
                if (!is_string($value) || $value === '') {
                    throw new InvalidSuite("$id: chybí parametr \"$name\".");
                }
                $params[$name] = $value;
            }
            if (isset($item['variable']) && preg_match(self::NAME, $params['variable'] ?? '') !== 1) {
                throw new InvalidSuite("$id: neplatný název proměnné.");
            }
            $params += self::extras($id, $check, $item);
            $label = $item['label'] ?? null;
            $feedback = $item['feedback'] ?? null;
            if (!is_string($label) || $label === '' || !is_string($feedback) || $feedback === '') {
                throw new InvalidSuite("$id: chybí \"label\" nebo \"feedback\".");
            }
            $isRequired = ($item['required'] ?? null) === true;
            $required += (int) $isRequired;
            $cases[$id] = [
                'id' => $id, 'label' => $label, 'required' => $isRequired, 'check' => $check,
                'params' => $params, 'feedback' => $feedback,
            ];
        }
        if ($required === 0) {
            throw new InvalidSuite('alespoň jeden scénář musí být povinný.');
        }

        return array_values($cases);
    }

    /**
     * The values a check puts into the student's solution. They are data only: numbers, texts,
     * true, false, null and lists of them, and contents of files in the test's copy.
     *
     * @param array<mixed> $item
     * @return array<string, mixed>
     * @throws InvalidSuite
     */
    private static function extras(string $id, string $check, array $item): array
    {
        if ($check === 'page-with') {
            $set = $item['set'] ?? [];
            $files = $item['files'] ?? [];
            if (!is_array($set) || !is_array($files) || $set + $files === []) {
                throw new InvalidSuite("$id: chybí \"set\" nebo \"files\".");
            }
            foreach ($set as $name => $value) {
                if (preg_match(self::NAME, (string) $name) !== 1 || !(is_scalar($value) || $value === null)) {
                    throw new InvalidSuite("$id: \"set\" přiřazuje proměnným text, číslo, true, false nebo null.");
                }
            }
            foreach ($files as $path => $contents) {
                if (preg_match(self::FILE, (string) $path) !== 1 || !(is_string($contents) || $contents === null)) {
                    throw new InvalidSuite("$id: \"files\" mapuje cestu v pracovní složce na obsah nebo null.");
                }
            }

            return ['set' => $set, 'files' => $files];
        }
        if ($check === 'function-returns') {
            $args = $item['args'] ?? null;
            $file = $item['file'] ?? null;
            if (preg_match(self::NAME, is_string($item['function']) ? $item['function'] : '') !== 1) {
                throw new InvalidSuite("$id: neplatný název funkce.");
            }
            if (!is_array($args) || !array_is_list($args) || !array_key_exists('returns', $item)) {
                throw new InvalidSuite("$id: chybí seznam \"args\" nebo hodnota \"returns\".");
            }
            if ($file !== null && (!is_string($file) || preg_match(self::FILE, $file) !== 1)) {
                throw new InvalidSuite("$id: neplatný soubor.");
            }

            return ['args' => $args, 'returns' => $item['returns'], 'file' => $file];
        }

        return [];
    }
}
