<?php

declare(strict_types=1);

namespace Pda\Learning;

use JsonException;
use Pda\Infrastructure\SafePath;
use Pda\Testing\InvalidSuite;
use Pda\Testing\Suite;

/**
 * Reads and validates one lesson directory. Used both when the catalog is checked and when
 * a lesson is displayed, so both apply the same rules.
 *
 * @phpstan-import-type Question from LessonContent
 * @phpstan-import-type ChecklistItem from LessonContent
 * @phpstan-import-type Variant from LessonContent
 */
final class LessonReader
{
    private const RUNNER_PROFILES = [
        'php-basic', 'php-unit', 'php-http', 'php-db', 'static-analysis', 'browser', 'integration-mock',
    ];
    private const TEXT_SECTIONS = ['theory', 'examples', 'assignment', 'summary'];

    /** @var list<string> */
    private array $errors = [];

    public function __construct(private readonly Environments $environments = new Environments())
    {
    }

    /** @param string $directory a lesson directory the caller has already confined to the course */
    public function read(string $directory, string $lessonId): LessonContent
    {
        $this->errors = [];
        $directory = $this->canonical($directory);
        $manifest = $this->json($directory, 'lesson.json');
        if ($manifest === null) {
            throw new InvalidManifest($this->errors);
        }

        if (($manifest['schemaVersion'] ?? null) !== CourseLoader::SCHEMA_VERSION) {
            $this->errors[] = "$lessonId: nepodporovaná hodnota schemaVersion.";
        }
        if (($manifest['id'] ?? null) !== $lessonId) {
            $this->errors[] = "$lessonId: ID v lesson.json se liší od ID v course.json.";
        }
        $contentVersion = $this->positiveInt($manifest, 'contentVersion', $lessonId);
        $minutes = $this->positiveInt($manifest, 'estimatedMinutes', $lessonId);

        $files = is_array($manifest['files'] ?? null) ? $manifest['files'] : [];
        $texts = [];
        foreach (self::TEXT_SECTIONS as $section) {
            $texts[$section] = $this->text($directory, $files[$section] ?? null, "$lessonId: files.$section");
        }
        $hints = $this->hints($this->text($directory, $files['hints'] ?? null, "$lessonId: files.hints"));
        if (count($hints) < 2) {
            $this->errors[] = "$lessonId: jsou potřeba alespoň dvě nápovědy (oddělené nadpisem ##).";
        }

        $questions = isset($files['quiz']) ? $this->questions($directory, $files['quiz']) : [];
        $checklist = isset($files['checklist']) ? $this->checklist($directory, $files['checklist']) : [];
        [$starterDir, $entrypoint] = $this->workspace($directory, $manifest['workspace'] ?? null, $lessonId);

        $testSuiteVersion = null;
        $testCases = [];
        $profile = null;
        $runner = $manifest['runner'] ?? null;
        if (is_array($runner)) {
            if (!in_array($runner['profile'] ?? null, self::RUNNER_PROFILES, true)) {
                $this->errors[] = "$lessonId: runner: nepovolený profile.";
            }
            $testSuiteVersion = $this->positiveInt($runner, 'testSuiteVersion', "$lessonId: runner");
            if ($entrypoint === null) {
                $this->errors[] = "$lessonId: runner potřebuje workspace s entrypointem.";
            }
            $cases = $this->text($directory, $runner['cases'] ?? null, "$lessonId: runner.cases");
            try {
                $testCases = $cases === '' ? [] : Suite::parse($cases);
            } catch (InvalidSuite $exception) {
                $this->errors[] = "$lessonId: runner.cases: {$exception->getMessage()}";
            }
            $profile = is_string($runner['profile'] ?? null) ? $runner['profile'] : null;
        }

        $rules = is_array($manifest['completion'] ?? null) ? $manifest['completion'] : [];
        $completion = [
            'reading' => ($rules['requireReading'] ?? null) === true,
            'quiz' => ($rules['requireQuiz'] ?? null) === true,
            'checklist' => ($rules['requireChecklist'] ?? null) === true,
            'tests' => ($rules['requireTests'] ?? null) === true,
        ];
        if (!in_array(true, $completion, true)) {
            $this->errors[] = "$lessonId: completion musí vyžadovat alespoň jednu část.";
        }
        $missing = ($completion['quiz'] && $questions === [])
            || ($completion['checklist'] && $checklist === [])
            || ($completion['tests'] && $testSuiteVersion === null);
        if ($missing) {
            $this->errors[] = "$lessonId: completion vyžaduje část, která v lekci chybí.";
        }

        $variants = $this->variants($directory, $manifest['variants'] ?? [], $lessonId);

        if ($this->errors !== []) {
            throw new InvalidManifest($this->errors);
        }

        return new LessonContent(
            $contentVersion,
            $testSuiteVersion,
            $texts,
            $hints,
            $questions,
            $checklist,
            $completion,
            $starterDir,
            $entrypoint,
            $minutes,
            $testCases,
            $profile,
            $variants,
        );
    }

    /**
     * Variants kept outside a lesson, in a JSON file with a "variants" list.
     *
     * @return list<Variant>
     */
    public function variantFile(string $directory, string $file): array
    {
        $this->errors = [];
        $directory = $this->canonical($directory);
        $data = $this->json($directory, $file);
        $variants = $this->variants($directory, $data['variants'] ?? null, $file);
        if ($this->errors !== []) {
            throw new InvalidManifest($this->errors);
        }

        return $variants;
    }

    /**
     * Instructions that differ by operating system. A "planned" variant is never shown, so it
     * may be written before anyone has tried its commands.
     *
     * @return list<Variant>
     */
    private function variants(string $directory, mixed $items, string $lessonId): array
    {
        if (!is_array($items) || !array_is_list($items)) {
            $this->errors[] = "$lessonId: variants musí být seznam.";
            return [];
        }

        $variants = [];
        $taken = [];
        foreach ($items as $index => $item) {
            $context = "$lessonId: variants[$index]";
            $item = is_array($item) ? $item : [];
            $selectors = [];
            foreach (is_array($item['for'] ?? null) ? $item['for'] : [] as $selector) {
                if (!is_string($selector) || !$this->environments->knows($selector)) {
                    $this->errors[] = "$context: neznámé prostředí.";
                } elseif (isset($taken[$selector])) {
                    $this->errors[] = "$context: prostředí $selector má dvě varianty.";
                } else {
                    $taken[$selector] = true;
                    $selectors[] = $selector;
                }
            }
            if ($selectors === []) {
                $this->errors[] = "$context: \"for\" musí jmenovat alespoň jedno prostředí.";
            }

            $status = $item['status'] ?? null;
            if (!in_array($status, ['ready', 'planned'], true)) {
                $this->errors[] = "$context: status musí být ready nebo planned.";
            }
            $sources = array_values(array_filter(
                is_array($item['sources'] ?? null) ? $item['sources'] : [],
                static fn (mixed $url): bool => is_string($url) && str_starts_with($url, 'https://'),
            ));
            $verifiedAt = is_string($item['verifiedAt'] ?? null) ? $item['verifiedAt'] : '';
            $verifiedOn = is_string($item['verifiedOn'] ?? null) ? $item['verifiedOn'] : '';
            $unverified = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $verifiedAt) !== 1 || $verifiedOn === '';
            if ($status === 'ready' && ($unverified || $sources === [])) {
                $this->errors[] = "$context: hotová varianta potřebuje verifiedAt, verifiedOn a https zdroj.";
            }

            $variants[] = [
                'for' => $selectors,
                'ready' => $status === 'ready',
                'text' => $this->text($directory, $item['file'] ?? null, "$context: file"),
                'verifiedAt' => $verifiedAt,
                'verifiedOn' => $verifiedOn,
                'sources' => $sources,
            ];
        }

        return $variants;
    }

    /** Files are confined by comparing real paths, so the directory must be a real path too. */
    private function canonical(string $directory): string
    {
        return realpath($directory) ?: throw new InvalidManifest(["Adresář neexistuje: $directory"]);
    }

    /** @return array<string, string> */
    private function hints(string $markdown): array
    {
        $parts = preg_split('/^(?=## )/m', $markdown) ?: [];
        $hints = [];
        foreach ($parts as $part) {
            if (str_starts_with($part, '## ')) {
                $hints['hint-' . (count($hints) + 1)] = trim($part);
            }
        }

        return $hints;
    }

    /** @return list<Question> */
    private function questions(string $directory, mixed $file): array
    {
        $data = $this->json($directory, $file);
        $questions = [];
        $ids = [];
        foreach ($this->items($data, 'questions', 'quiz') as $item) {
            $id = $this->uniqueId($item, $ids, 'quiz');
            $context = "quiz: $id";
            $type = $item['type'] ?? null;
            $options = [];
            $optionIds = [];
            foreach ($this->items($item, 'options', $context) as $option) {
                $options[] = [
                    'id' => $this->uniqueId($option, $optionIds, $context),
                    'text' => $this->string($option, 'text', $context),
                ];
            }
            $correct = array_values(array_filter(
                is_array($item['correct'] ?? null) ? $item['correct'] : [],
                static fn (mixed $value): bool => is_string($value) && isset($optionIds[$value]),
            ));
            if (
                !in_array($type, ['single', 'multiple'], true)
                || $correct === []
                || $correct !== ($item['correct'] ?? null)
                || ($type === 'single' && count($correct) !== 1)
            ) {
                $this->errors[] = "$context: neplatný typ nebo správné odpovědi.";
            }
            $questions[] = [
                'id' => $id,
                'type' => (string) (is_string($type) ? $type : ''),
                'question' => $this->string($item, 'question', $context),
                'options' => $options,
                'correct' => $correct,
                'explanation' => $this->string($item, 'explanation', $context),
            ];
        }

        return $questions;
    }

    /** @return list<ChecklistItem> */
    private function checklist(string $directory, mixed $file): array
    {
        $data = $this->json($directory, $file);
        $items = [];
        $ids = [];
        foreach ($this->items($data, 'items', 'checklist') as $item) {
            $id = $this->uniqueId($item, $ids, 'checklist');
            $items[] = [
                'id' => $id,
                'label' => $this->string($item, 'label', "checklist: $id"),
                'required' => ($item['required'] ?? null) === true,
            ];
        }

        return $items;
    }

    /** @return array{?string, ?string} */
    private function workspace(string $directory, mixed $workspace, string $lessonId): array
    {
        if ($workspace === null) {
            return [null, null];
        }
        $starter = is_array($workspace) ? SafePath::resolve($directory, $workspace['starterPath'] ?? null) : null;
        $entrypoint = is_array($workspace) ? ($workspace['entrypoint'] ?? null) : null;
        if (
            $starter === null || !is_dir($starter)
            || !is_string($entrypoint) || SafePath::resolve($starter, $entrypoint) === null
        ) {
            $this->errors[] = "$lessonId: workspace: chybí starterPath nebo entrypoint.";
            return [null, null];
        }

        return [$starter, $entrypoint];
    }

    private function text(string $directory, mixed $file, string $context): string
    {
        $path = SafePath::resolve($directory, $file);
        $contents = $path !== null && is_file($path) ? file_get_contents($path) : false;
        if ($contents === false || trim($contents) === '') {
            $this->errors[] = "$context: chybí povinný soubor, je prázdný nebo má nepovolenou cestu.";
            return '';
        }

        // The same lesson must read identically from a Windows checkout.
        return str_replace("\r\n", "\n", $contents);
    }

    /** @return array<mixed>|null */
    private function json(string $directory, mixed $file): ?array
    {
        $name = is_string($file) ? $file : '?';
        $raw = $this->text($directory, $file, $name);
        if ($raw === '') {
            return null;
        }
        try {
            $data = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            $this->errors[] = "$name: neplatný JSON ({$exception->getMessage()}).";
            return null;
        }
        if (!is_array($data)) {
            $this->errors[] = "$name: očekáván JSON objekt.";
            return null;
        }

        return $data;
    }

    /**
     * @param array<mixed>|null $data
     * @return list<array<mixed>>
     */
    private function items(?array $data, string $key, string $context): array
    {
        $items = $data[$key] ?? null;
        if (!is_array($items) || $items === [] || array_filter($items, is_array(...)) !== $items) {
            $this->errors[] = "$context: \"$key\" musí být neprázdný seznam objektů.";
            return [];
        }

        return array_values($items);
    }

    /**
     * @param array<mixed> $item
     * @param array<string, true> $seen
     */
    private function uniqueId(array $item, array &$seen, string $context): string
    {
        $id = $item['id'] ?? null;
        if (!is_string($id) || preg_match('/^[a-z][a-z0-9]*(-[a-z0-9]+)*$/D', $id) !== 1 || isset($seen[$id])) {
            $this->errors[] = "$context: ID musí být jedinečný slug začínající písmenem.";
            return '';
        }
        $seen[$id] = true;

        return $id;
    }

    /** @param array<mixed> $data */
    private function string(array $data, string $key, string $context): string
    {
        $value = $data[$key] ?? null;
        if (!is_string($value) || trim($value) === '') {
            $this->errors[] = "$context: \"$key\" musí být neprázdný text.";
            return '';
        }

        return $value;
    }

    /** @param array<mixed> $data */
    private function positiveInt(array $data, string $key, string $context): int
    {
        $value = $data[$key] ?? null;
        if (!is_int($value) || $value < 1) {
            $this->errors[] = "$context: \"$key\" musí být kladné celé číslo.";
            return 0;
        }

        return $value;
    }
}
