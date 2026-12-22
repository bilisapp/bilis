<?php

namespace App\Services\Localization;

use App\Services\Tools\ToolCatalog;

/**
 * What the public menu, the footer and the homepage's feature list link to.
 *
 * One map, so the three can never send a reader to different places for the
 * same feature. Names and one-line descriptions are in
 * `lang/{locale}/public/chrome.php` under `menu.items`; a tool's name comes
 * from the tool catalog.
 *
 * @phpstan-type MenuItem array{key: string, name: string, detail: string, page: string, params: array<string, string>, fragment: string, plate: array{image: string, line: string}|null}
 */
final class PublicMenu
{
    /** Item key to page, route parameters, fragment and the drawing beside it. */
    private const ITEMS = [
        'logs' => ['features.logs', [], '', 'flounder'],
        'traces' => ['features.traces', [], '', 'turtle'],
        'metrics' => ['features.metrics', [], '', 'seahorses'],
        'issues' => ['features.issues', [], '', 'shoal'],
        'alerts' => ['features.alerts', [], '', 'pufferfish'],
        'uptime' => ['features.uptime', [], '', 'terns'],
        'status' => ['features.status-pages', [], '', 'lighthouse'],
        'agent' => ['features.mcp', [], '', 'anchovy'],
        'autofix' => ['features.autofix', [], '', 'wrasse'],
        'quickstart' => ['docs.show', ['section' => 'getting-started', 'page' => 'quickstart'], '', null],
        'blog' => ['blog.index', [], '', null],
        'glossary' => ['glossary.index', [], '', null],
        'timestamp' => ['tools.timestamp', [], '', null],
        'uptime_tool' => ['tools.uptime', [], '', null],
        'log_cost' => ['tools.log-cost', [], '', null],
        'log_levels' => ['tools.log-levels', [], '', null],
        'datadog' => ['compare.datadog', [], '', null],
    ];

    private const FEATURES = [
        'see' => ['logs', 'traces', 'metrics'],
        'know' => ['issues', 'alerts', 'uptime', 'status'],
        'fix' => ['agent', 'autofix'],
    ];

    private const LEARN = [
        'read' => ['quickstart', 'blog', 'glossary'],
        'tools' => ['log_cost', 'uptime_tool', 'timestamp', 'log_levels'],
        'compare' => ['datadog'],
    ];

    /**
     * @return array<string, list<MenuItem>>
     */
    public static function features(): array
    {
        return self::groups(self::FEATURES);
    }

    /**
     * One feature by its key, for the page about it.
     *
     * @param  key-of<self::ITEMS>  $key
     * @return MenuItem
     */
    public static function feature(string $key): array
    {
        return self::item($key);
    }

    /**
     * @return array<string, list<MenuItem>>
     */
    public static function learn(): array
    {
        return self::groups(self::LEARN);
    }

    /**
     * @param  array<string, list<key-of<self::ITEMS>>>  $groups
     * @return array<string, list<MenuItem>>
     */
    private static function groups(array $groups): array
    {
        return array_map(fn (array $keys): array => array_map(self::item(...), $keys), $groups);
    }

    /**
     * @param  key-of<self::ITEMS>  $key
     * @return MenuItem
     */
    private static function item(string $key): array
    {
        [$page, $params, $fragment, $image] = self::ITEMS[$key];

        return [
            'key' => $key,
            'name' => array_column(ToolCatalog::all(), 'name', 'route')[$page]
                ?? (string) __("public/chrome.menu.items.{$key}.name"),
            'detail' => (string) __("public/chrome.menu.items.{$key}.detail"),
            'page' => $page,
            'params' => $params,
            'fragment' => $fragment,
            'plate' => $image === null ? null : [
                'image' => "/plates/{$image}.webp",
                'line' => (string) __("public/chrome.menu.items.{$key}.plate"),
            ],
        ];
    }
}
