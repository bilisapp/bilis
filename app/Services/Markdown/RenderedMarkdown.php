<?php

namespace App\Services\Markdown;

/**
 * The rendered HTML of one markdown file plus the headings a surface can
 * build an "On this page" list from.
 */
class RenderedMarkdown
{
    /**
     * The heading over a docs page's questions, on the page, in its contents
     * list and in its markdown copy. The docs are English only; the blog takes
     * the same words from `lang/{locale}/public/chrome.php`.
     */
    public const FAQ_HEADING = 'Frequently asked questions';

    /**
     * @param  array<int, array{id: string, title: string, level: int}>  $tableOfContents
     */
    public function __construct(
        public readonly string $html,
        public readonly array $tableOfContents,
    ) {}

    /**
     * The contents list of a page that prints its questions after the prose.
     *
     * `faq` is the id `<x-public.faq>` gives its heading.
     *
     * @param  list<array{q: string, a: string}>  $faq
     * @return array<int, array{id: string, title: string, level: int}>
     */
    public function contents(array $faq, string $heading = self::FAQ_HEADING): array
    {
        return $faq === []
            ? $this->tableOfContents
            : [...$this->tableOfContents, ['id' => 'faq', 'title' => $heading, 'level' => 2]];
    }
}
