<?php

namespace App\Services\Tools;

/**
 * The free public tools, in the order the index lists them.
 *
 * One list feeds the /tools index, the "more tools" strip on every tool page
 * and the sitemap, so adding a tool here is what makes it discoverable. Names
 * and summaries are in `lang/{locale}/tools/catalog.php`.
 */
final class ToolCatalog
{
    /** Route name to key in the catalog's language file. */
    private const TOOLS = [
        'tools.log-cost' => 'log-cost',
        'tools.uptime' => 'uptime',
        'tools.collector-config' => 'collector-config',
        'tools.percentile' => 'percentile',
        'tools.log-levels' => 'log-levels',
        'tools.traceparent' => 'traceparent',
        'tools.timestamp' => 'timestamp',
        'tools.crawler-view' => 'crawler-view',
    ];

    /** The few the homepage shows, in its order. */
    private const FEATURED = ['tools.log-cost', 'tools.uptime', 'tools.collector-config', 'tools.timestamp'];

    /**
     * @return list<array{route: string, name: string, summary: string}>
     */
    public static function all(): array
    {
        return array_map(self::tool(...), array_keys(self::TOOLS));
    }

    /**
     * @return list<array{route: string, name: string, summary: string}>
     */
    public static function featured(): array
    {
        return array_map(self::tool(...), self::FEATURED);
    }

    /**
     * Every tool except the one being shown.
     *
     * @return list<array{route: string, name: string, summary: string}>
     */
    public static function except(string $route): array
    {
        return array_values(array_filter(self::all(), fn (array $tool): bool => $tool['route'] !== $route));
    }

    /**
     * @param  key-of<self::TOOLS>  $route
     * @return array{route: string, name: string, summary: string}
     */
    public static function tool(string $route): array
    {
        $key = self::TOOLS[$route];

        return [
            'route' => $route,
            'name' => ToolText::line("catalog.{$key}.name"),
            'summary' => ToolText::line("catalog.{$key}.summary"),
        ];
    }
}
