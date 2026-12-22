<?php

namespace App\Services\Markdown;

/**
 * A deliberately small front matter reader for the markdown files that ship
 * with the application — documentation pages and blog posts alike.
 *
 * The content is ours, so the format is a flat `key: value` block between two
 * `---` fences — enough for a title, a description, a date and a nav order,
 * and not enough to justify a YAML dependency. The one nested shape it reads
 * is a list of questions, because those are also published as structured data:
 *
 *     faq:
 *       - q: Does Bilis support gRPC?
 *         a: No. OTLP is accepted over HTTP only.
 */
class FrontMatter
{
    /**
     * Split a document into its front matter attributes and its markdown body.
     *
     * @return array{attributes: array<string, string>, faq: list<array{q: string, a: string}>, body: string}
     */
    public static function parse(string $contents): array
    {
        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents) ?? $contents;
        $contents = str_replace("\r\n", "\n", $contents);

        if (! str_starts_with($contents, "---\n")) {
            return ['attributes' => [], 'faq' => [], 'body' => $contents];
        }

        $end = strpos($contents, "\n---", 3);

        if ($end === false) {
            return ['attributes' => [], 'faq' => [], 'body' => $contents];
        }

        $block = substr($contents, 4, $end - 3);
        $body = ltrim(substr($contents, $end + 4), "\n");

        [$block, $faq] = self::extractFaq($block);

        return ['attributes' => self::attributes($block), 'faq' => $faq, 'body' => $body];
    }

    /**
     * Lift the `faq:` list out of a block, leaving the flat lines behind.
     *
     * The list ends at the first line that is not indented. A question with
     * no answer is dropped: it could be neither shown nor marked up.
     *
     * @return array{0: string, 1: list<array{q: string, a: string}>}
     */
    private static function extractFaq(string $block): array
    {
        $flat = [];
        $entries = [];
        $inside = false;

        foreach (explode("\n", $block) as $line) {
            if (rtrim($line) === 'faq:') {
                $inside = true;

                continue;
            }

            if ($inside && preg_match('/^\s+(-\s+)?(q|a):\s*(.*)$/', $line, $matches) === 1) {
                if ($matches[2] === 'q') {
                    $entries[] = ['q' => self::unquote($matches[3]), 'a' => ''];
                } elseif ($entries !== []) {
                    $entries[count($entries) - 1]['a'] = self::unquote($matches[3]);
                }

                continue;
            }

            if ($inside && trim($line) === '') {
                continue;
            }

            $inside = false;
            $flat[] = $line;
        }

        $complete = array_filter($entries, fn (array $entry): bool => $entry['q'] !== '' && $entry['a'] !== '');

        return [implode("\n", $flat), array_values($complete)];
    }

    /**
     * Remove one matching pair of surrounding quotes, and only a pair: an
     * answer may legitimately end in a quoted word.
     */
    private static function unquote(string $value): string
    {
        $value = trim($value);

        return preg_match('/^(["\'])(.*)\1$/', $value, $matches) === 1 ? $matches[2] : $value;
    }

    /**
     * Read the `key: value` lines of a front matter block.
     *
     * @return array<string, string>
     */
    private static function attributes(string $block): array
    {
        $attributes = [];

        foreach (explode("\n", $block) as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $separator = strpos($line, ':');

            if ($separator === false) {
                continue;
            }

            $key = trim(substr($line, 0, $separator));
            $value = trim(substr($line, $separator + 1));

            if ($key === '') {
                continue;
            }

            $attributes[$key] = trim($value, '"\'');
        }

        return $attributes;
    }
}
