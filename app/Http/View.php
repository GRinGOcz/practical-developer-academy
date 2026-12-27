<?php

declare(strict_types=1);

namespace Pda\Http;

use DateTimeImmutable;
use DateTimeZone;
use Latte\Engine;
use Latte\Feature;
use Latte\Loaders\FileLoader;
use Pda\Infrastructure\Directory;

final readonly class View
{
    private Engine $latte;

    public function __construct(string $templateDir, string $cacheDir, bool $autoRefresh, DateTimeZone $timezone)
    {
        Directory::ensure($cacheDir);
        $this->latte = new Engine();
        $this->latte->setLoader(new FileLoader($templateDir));
        $this->latte->setCacheDirectory($cacheDir);
        $this->latte->setAutoRefresh($autoRefresh);
        $this->latte->setFeature(Feature::StrictParsing);
        // Times are stored as UTC timestamps and shown in the configured zone.
        $this->latte->addFilter('localtime', static fn (int $timestamp): string
            => (new DateTimeImmutable("@$timestamp"))->setTimezone($timezone)->format('j. n. Y H:i'));
    }

    /** @param array<string, mixed> $params */
    public function render(string $template, array $params = [], int $status = 200): Response
    {
        return new Response($status, $this->latte->renderToString($template, $params));
    }
}
