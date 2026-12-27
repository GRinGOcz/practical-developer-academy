<?php

declare(strict_types=1);

namespace Pda\Learning;

use JsonException;

/**
 * Reads course.json and the manifests of ready lessons. Anything doubtful is an error:
 * a course is either loaded whole or not at all.
 *
 * @phpstan-import-type Group from Course
 * @phpstan-import-type Lesson from Course
 */
final class CourseLoader
{
    public const SCHEMA_VERSION = 1;
    private const STAGES = ['setup', 'study', 'assignments', 'projects'];
    private const STATUSES = ['planned', 'ready', 'archived'];
    private const RUNNER_PROFILES = [
        'php-basic', 'php-unit', 'php-http', 'php-db', 'static-analysis', 'browser', 'integration-mock',
    ];
    private const REQUIRED_FILES = ['theory', 'examples', 'assignment', 'hints', 'summary'];

    /** @var list<string> */
    private array $errors = [];

    /** @var array<string, string> raw contents of every manifest read, for the hash */
    private array $sources = [];

    public function load(string $courseDir): Course
    {
        $this->errors = [];
        $this->sources = [];

        $root = realpath($courseDir);
        if ($root === false) {
            throw new InvalidManifest(['Adresář kurzu neexistuje.']);
        }

        $data = $this->readJson($root . '/course.json', 'course.json');
        if ($data === null) {
            throw new InvalidManifest($this->errors);
        }

        if (($data['schemaVersion'] ?? null) !== self::SCHEMA_VERSION) {
            throw new InvalidManifest(['course.json: nepodporovaná hodnota schemaVersion.']);
        }

        $id = $this->slug($data, 'id', 'course.json');
        $title = $this->text($data, 'title', 'course.json');
        $language = $this->text($data, 'language', 'course.json');
        $version = $this->positiveInt($data, 'version', 'course.json');
        $groups = $this->groups($data['groups'] ?? null);
        $lessons = $this->lessons($data['lessons'] ?? null, $root, array_column($groups, 'id'));
        $this->checkPrerequisites($lessons);

        if ($this->errors !== []) {
            throw new InvalidManifest($this->errors);
        }

        ksort($this->sources);
        $hash = hash('sha256', serialize($this->sources));

        return new Course($id, $title, $language, $version, $hash, $groups, $lessons);
    }

    /** @return list<Group> */
    private function groups(mixed $items): array
    {
        $groups = [];
        $seen = [];
        foreach ($this->objects($items, 'groups') as $index => $item) {
            $context = "groups[$index]";
            $group = [
                'id' => $this->slug($item, 'id', $context),
                'stage' => $this->oneOf($item, 'stage', self::STAGES, $context),
                'title' => $this->text($item, 'title', $context),
            ];
            if (isset($seen[$group['id']])) {
                $this->errors[] = "$context: duplicitní ID skupiny {$group['id']}.";
            }
            $seen[$group['id']] = true;
            $groups[] = $group;
        }

        return $groups;
    }

    /**
     * @param list<string> $groupIds
     * @return list<Lesson>
     */
    private function lessons(mixed $items, string $root, array $groupIds): array
    {
        $lessons = [];
        $ids = [];
        $orders = [];
        foreach ($this->objects($items, 'lessons') as $index => $item) {
            $id = $this->slug($item, 'id', "lessons[$index]");
            $context = $id !== '' ? $id : "lessons[$index]";
            $lesson = [
                'id' => $id,
                'number' => $this->text($item, 'number', $context),
                'order' => $this->positiveInt($item, 'order', $context),
                'groupId' => $this->slug($item, 'groupId', $context),
                'title' => $this->text($item, 'title', $context),
                'summary' => $this->text($item, 'summary', $context),
                'status' => $this->oneOf($item, 'status', self::STATUSES, $context),
                'prerequisites' => $this->stringList($item['prerequisites'] ?? [], "$context: prerequisites"),
                'contentVersion' => null,
                'testSuiteVersion' => null,
            ];

            if (isset($ids[$id])) {
                $this->errors[] = "$context: duplicitní ID lekce.";
            }
            if (isset($orders[$lesson['order']])) {
                $this->errors[] = "$context: duplicitní pořadí {$lesson['order']}.";
            }
            if (!in_array($lesson['groupId'], $groupIds, true)) {
                $this->errors[] = "$context: neznámá skupina {$lesson['groupId']}.";
            }
            $ids[$id] = true;
            $orders[$lesson['order']] = true;

            if ($lesson['status'] === 'ready') {
                [$lesson['contentVersion'], $lesson['testSuiteVersion']]
                    = $this->readyLesson($item, $id, $root, $context);
            }
            $lessons[] = $lesson;
        }

        return $lessons;
    }

    /**
     * @param array<mixed> $item
     * @return array{?int, ?int}
     */
    private function readyLesson(array $item, string $id, string $root, string $context): array
    {
        $directory = $this->safePath($root, $item['path'] ?? null, "$context: path");
        if ($directory === null) {
            return [null, null];
        }

        $manifestPath = $this->safePath($directory, 'lesson.json', "$context: lesson.json");
        $manifest = $manifestPath === null ? null : $this->readJson($manifestPath, "$context: lesson.json");
        if ($manifest === null) {
            return [null, null];
        }

        if (($manifest['schemaVersion'] ?? null) !== self::SCHEMA_VERSION) {
            $this->errors[] = "$context: nepodporovaná hodnota schemaVersion.";
        }
        if (($manifest['id'] ?? null) !== $id) {
            $this->errors[] = "$context: ID v lesson.json se liší od ID v course.json.";
        }
        $contentVersion = $this->positiveInt($manifest, 'contentVersion', $context);

        $files = is_array($manifest['files'] ?? null) ? $manifest['files'] : [];
        foreach (self::REQUIRED_FILES as $required) {
            if (!isset($files[$required])) {
                $this->errors[] = "$context: chybí povinný soubor \"$required\".";
            }
        }
        foreach ($files as $key => $file) {
            $path = $this->safePath($directory, $file, "$context: files.$key");
            if ($path !== null && !is_file($path)) {
                $this->errors[] = "$context: files.$key není soubor.";
            }
        }

        $testSuiteVersion = null;
        $runner = $manifest['runner'] ?? null;
        if (is_array($runner)) {
            $this->oneOf($runner, 'profile', self::RUNNER_PROFILES, "$context: runner");
            $testSuiteVersion = $this->positiveInt($runner, 'testSuiteVersion', "$context: runner");
            $this->safePath($directory, $runner['cases'] ?? null, "$context: runner.cases");
        }

        return [$contentVersion, $testSuiteVersion];
    }

    /** Resolves a relative path that must exist inside $root without passing through a link. */
    private function safePath(string $root, mixed $relative, string $context): ?string
    {
        if (!is_string($relative) || preg_match('#^[A-Za-z0-9._-]+(/[A-Za-z0-9._-]+)*$#D', $relative) !== 1) {
            $this->errors[] = "$context: nepovolená cesta.";
            return null;
        }

        $current = $root;
        foreach (explode('/', $relative) as $segment) {
            if ($segment === '.' || $segment === '..') {
                $this->errors[] = "$context: nepovolená cesta.";
                return null;
            }
            $current .= DIRECTORY_SEPARATOR . $segment;
            if (is_link($current)) {
                $this->errors[] = "$context: symbolické odkazy nejsou povoleny.";
                return null;
            }
        }

        $real = realpath($current);
        // A Windows junction is not reported by is_link(), but realpath() resolves it elsewhere.
        if ($real === false || !str_starts_with($real, $root . DIRECTORY_SEPARATOR)) {
            $this->errors[] = "$context: soubor neexistuje nebo leží mimo povolený adresář.";
            return null;
        }

        return $real;
    }

    /** @param list<Lesson> $lessons */
    private function checkPrerequisites(array $lessons): void
    {
        $graph = array_column($lessons, 'prerequisites', 'id');
        foreach ($graph as $id => $prerequisites) {
            foreach ($prerequisites as $prerequisite) {
                if (!isset($graph[$prerequisite])) {
                    $this->errors[] = "$id: neexistující předpoklad $prerequisite.";
                }
            }
            if (count($prerequisites) !== count(array_unique($prerequisites))) {
                $this->errors[] = "$id: opakovaný předpoklad.";
            }
        }

        $state = [];
        $visit = function (string $id) use (&$visit, &$state, $graph): void {
            if (($state[$id] ?? null) === 'done' || !isset($graph[$id])) {
                return;
            }
            if (($state[$id] ?? null) === 'visiting') {
                $this->errors[] = "$id: cyklus v předpokladech.";
                return;
            }
            $state[$id] = 'visiting';
            foreach ($graph[$id] as $prerequisite) {
                $visit($prerequisite);
            }
            $state[$id] = 'done';
        };
        foreach (array_keys($graph) as $id) {
            $visit((string) $id);
        }
    }

    /** @return array<mixed>|null */
    private function readJson(string $path, string $context): ?array
    {
        $raw = is_file($path) && !is_link($path) ? file_get_contents($path) : false;
        if ($raw === false) {
            $this->errors[] = "$context: soubor nelze přečíst.";
            return null;
        }
        $this->sources[$context] = str_replace("\r\n", "\n", $raw);

        try {
            $data = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            $this->errors[] = "$context: neplatný JSON ({$exception->getMessage()}).";
            return null;
        }
        if (!is_array($data)) {
            $this->errors[] = "$context: očekáván JSON objekt.";
            return null;
        }

        return $data;
    }

    /** @return array<int, array<mixed>> */
    private function objects(mixed $items, string $context): array
    {
        if (!is_array($items) || !array_is_list($items) || $items === []) {
            $this->errors[] = "$context: očekáván neprázdný seznam.";
            return [];
        }

        $objects = [];
        foreach ($items as $index => $item) {
            if (is_array($item)) {
                $objects[$index] = $item;
            } else {
                $this->errors[] = "{$context}[$index]: očekáván objekt.";
            }
        }

        return $objects;
    }

    /** @param array<mixed> $data */
    private function text(array $data, string $key, string $context): string
    {
        $value = $data[$key] ?? null;
        if (!is_string($value) || trim($value) === '') {
            $this->errors[] = "$context: \"$key\" musí být neprázdný text.";
            return '';
        }

        return $value;
    }

    /** @param array<mixed> $data */
    private function slug(array $data, string $key, string $context): string
    {
        $value = $data[$key] ?? null;
        if (!is_string($value) || preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/D', $value) !== 1) {
            $this->errors[] = "$context: \"$key\" musí být slug (a-z, 0-9, pomlčka).";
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

    /**
     * @param array<mixed> $data
     * @param list<string> $allowed
     */
    private function oneOf(array $data, string $key, array $allowed, string $context): string
    {
        $value = $data[$key] ?? null;
        if (!is_string($value) || !in_array($value, $allowed, true)) {
            $this->errors[] = "$context: \"$key\" musí být jedna z hodnot " . implode(', ', $allowed) . '.';
            return '';
        }

        return $value;
    }

    /** @return list<string> */
    private function stringList(mixed $value, string $context): array
    {
        if (!is_array($value) || !array_is_list($value) || array_filter($value, is_string(...)) !== $value) {
            $this->errors[] = "$context: očekáván seznam textů.";
            return [];
        }

        /** @var list<string> $value */
        return $value;
    }
}
