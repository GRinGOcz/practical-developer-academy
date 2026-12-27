<?php

declare(strict_types=1);

namespace Pda\Testing;

use JsonException;

/**
 * The checks of one lesson, read from its cases file. A lesson chooses checks from a fixed
 * list and fills in their parameters; it cannot supply commands or code.
 *
 * @phpstan-type TestCaseSpec array{id: string, label: string, required: bool, check: string,
 *     params: array<string, string>, feedback: string}
 */
final class Suite
{
    /** check name => required parameters */
    public const CHECKS = [
        'lint' => [],
        'runs-cleanly' => [],
        'element-filled' => ['element', 'placeholder'],
        'element-contains' => ['element', 'text'],
        'title-equals' => ['element'],
        'variable-controls' => ['variable', 'element'],
        'has-comment' => ['placeholder'],
    ];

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
            if (isset($params['variable']) && preg_match('/^[a-zA-Z_]\w*$/D', $params['variable']) !== 1) {
                throw new InvalidSuite("$id: neplatný název proměnné.");
            }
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
}
