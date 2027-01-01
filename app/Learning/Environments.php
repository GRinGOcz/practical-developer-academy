<?php

declare(strict_types=1);

namespace Pda\Learning;

use RuntimeException;

/**
 * The operating systems lessons can give instructions for (courses/environments.json).
 * A lesson names them by profile ID, "family:apt" or "os:linux".
 *
 * @phpstan-type Profile array{id: string, label: string, os: string, family?: string}
 * @phpstan-import-type Variant from LessonContent
 */
final class Environments
{
    /** @var array<string, Profile>|null */
    private ?array $profiles = null;

    public function __construct(private readonly string $file = __DIR__ . '/../../courses/environments.json')
    {
    }

    /** @return array<string, Profile> by ID, in the order they are offered */
    public function all(): array
    {
        if ($this->profiles !== null) {
            return $this->profiles;
        }
        $data = json_decode((string) file_get_contents($this->file), true, 8, JSON_THROW_ON_ERROR);
        $profiles = [];
        foreach (is_array($data) && is_array($data['profiles'] ?? null) ? $data['profiles'] : [] as $profile) {
            if (
                !is_array($profile) || !is_string($profile['id'] ?? null) || !is_string($profile['label'] ?? null)
                || !is_string($profile['os'] ?? null) || !is_string($profile['family'] ?? '')
                || isset($profiles[$profile['id']])
            ) {
                throw new RuntimeException('environments.json: neplatný nebo duplicitní profil.');
            }
            /** @var Profile $profile */
            $profiles[$profile['id']] = $profile;
        }

        return $this->profiles = $profiles ?: throw new RuntimeException('environments.json neobsahuje profily.');
    }

    /** @return Profile|null */
    public function profile(string $id): ?array
    {
        return $this->all()[$id] ?? null;
    }

    public function knows(string $selector): bool
    {
        foreach ($this->all() as $profile) {
            if (in_array($selector, $this->selectors($profile), true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The most precise ready variant for a profile: its own, then its family's, then its system's.
     *
     * @param list<Variant> $variants
     * @return Variant|null
     */
    public function match(array $variants, string $profileId): ?array
    {
        $profile = $this->profile($profileId);
        foreach ($profile === null ? [] : $this->selectors($profile) as $selector) {
            foreach ($variants as $variant) {
                if ($variant['ready'] && in_array($selector, $variant['for'], true)) {
                    return $variant;
                }
            }
        }

        return null;
    }

    /**
     * Whether a lesson gives instructions per system but none for the chosen one.
     *
     * @param list<Variant> $variants
     */
    public function lacks(array $variants, ?string $profileId): bool
    {
        return $variants !== [] && $profileId !== null && $this->match($variants, $profileId) === null;
    }

    /** @param list<string> $selectors */
    public function describe(array $selectors): string
    {
        $labels = [];
        foreach ($this->all() as $profile) {
            if (array_intersect($this->selectors($profile), $selectors) !== []) {
                $labels[] = $profile['label'];
            }
        }

        return implode(', ', $labels);
    }

    /**
     * @param Profile $profile
     * @return list<string> from the most precise
     */
    private function selectors(array $profile): array
    {
        return array_values(array_filter([
            $profile['id'],
            isset($profile['family']) ? "family:{$profile['family']}" : null,
            "os:{$profile['os']}",
        ]));
    }
}
