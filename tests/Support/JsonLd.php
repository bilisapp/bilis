<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * Reads the structured data a page publishes.
 */
class JsonLd
{
    /**
     * Every node of every JSON-LD block on a page, keyed by its `@type`.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function nodes(string $html): array
    {
        preg_match_all('/<script type="application\/ld\+json"[^>]*>(.*?)<\/script>/s', $html, $matches);

        $nodes = [];

        foreach ($matches[1] as $block) {
            foreach (json_decode($block, true, flags: JSON_THROW_ON_ERROR)['@graph'] as $node) {
                $nodes[$node['@type']] = $node;
            }
        }

        return $nodes;
    }
}
