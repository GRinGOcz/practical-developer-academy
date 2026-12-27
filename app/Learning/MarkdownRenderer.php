<?php

declare(strict_types=1);

namespace Pda\Learning;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;

/** Markdown to HTML. Raw HTML is shown as text and unsafe link schemes are removed. */
final class MarkdownRenderer
{
    private ?MarkdownConverter $converter = null;

    /** @return array{html: string, headings: list<array{id: string, text: string}>} */
    public function render(string $markdown, string $idPrefix = 'section'): array
    {
        if ($this->converter === null) {
            $environment = new Environment([
                'html_input' => 'escape',
                'allow_unsafe_links' => false,
                'max_nesting_level' => 20,
            ]);
            $environment->addExtension(new CommonMarkCoreExtension());
            $environment->addExtension(new TableExtension());
            $this->converter = new MarkdownConverter($environment);
        }

        $headings = [];
        $html = preg_replace_callback(
            '#<h2>(.*?)</h2>#s',
            static function (array $match) use (&$headings, $idPrefix): string {
                $id = $idPrefix . '-' . (count($headings) + 1);
                $headings[] = ['id' => $id, 'text' => html_entity_decode(strip_tags($match[1]), ENT_QUOTES)];

                return "<h2 id=\"$id\">{$match[1]}</h2>";
            },
            $this->converter->convert($markdown)->getContent(),
        );

        return ['html' => (string) $html, 'headings' => $headings];
    }
}
