<?php

namespace App\Services\Seo;

use App\Services\Blog\BlogPost;
use App\Services\Blog\BlogRepository;
use App\Services\Docs\DocsPage;
use App\Services\Docs\DocsRepository;
use App\Services\Glossary\GlossaryEntry;
use App\Services\Glossary\GlossaryRepository;
use App\Services\Localization\PublicMenu;
use App\Services\Localization\PublicPages;
use App\Services\Plans\PlanLimits;
use App\Services\Tools\ToolCatalog;
use Illuminate\Support\Str;

/**
 * The `/llms.txt` index, in the llmstxt.org shape: a title, a summary, a few
 * facts, then sections of links.
 *
 * The links come from the repositories behind the pages, so a new docs page,
 * term, tool or post lists itself. The documentation links to its raw
 * markdown, which is what a language model reads best.
 */
class LlmsText
{
    public function __construct(
        private readonly DocsRepository $docs,
        private readonly GlossaryRepository $glossary,
        private readonly BlogRepository $blog,
        private readonly PlanLimits $limits,
        private readonly PublicPages $pages,
    ) {}

    public function render(): string
    {
        $name = (string) config('app.name', 'Bilis');

        $blocks = [
            '# '.$name,
            "> {$name} stores logs, traces and metrics in OpenTelemetry formats on a server you run. People search them in a web interface and coding agents read them through a read-only MCP server. A hosted service with a free plan is also available.",
            implode("\n", array_map(fn (string $fact): string => '- '.$fact, $this->facts($name))),
            $this->section('Product', [
                $this->link('Features', route('features'), 'Everything the product does, with a page for each feature.'),
                ...array_map(
                    fn (array $feature): string => $this->link($feature['name'], route($feature['page']), $feature['detail'].'.'),
                    array_merge(...array_values(PublicMenu::features())),
                ),
                $this->link('Pricing', route('pricing'), 'The hosted Free plan and its limits. Self-hosting is free.'),
                $this->link('Contact', route('contact.show'), 'Questions, and anything larger than the Free plan.'),
            ]),
        ];

        foreach ($this->docs->sections() as $section) {
            $blocks[] = $this->section('Docs: '.$section->title, array_map(
                fn (DocsPage $page): string => $this->link($page->title, $page->markdownUrl(), $page->description),
                $section->pages,
            ));
        }

        $blocks[] = $this->section('Free tools', array_map(
            fn (array $tool): string => $this->link($tool['name'], route($tool['route']), $tool['summary']),
            ToolCatalog::all(),
        ));

        $blocks[] = $this->section('Glossary', array_map(
            fn (GlossaryEntry $entry): string => $this->link($entry->term, $entry->url(), $entry->description),
            $this->glossary->entries(),
        ));

        $blocks[] = $this->section('Compare', [
            $this->link("{$name} and Datadog", route('compare.datadog'), 'Cost and scope side by side, including when to stay on Datadog.'),
        ]);

        $blocks[] = $this->section('Blog', array_map(
            fn (BlogPost $post): string => $this->link($post->title, $post->url(), $post->description),
            $this->blog->posts(),
        ));

        $blocks[] = $this->section('Other languages', array_map(
            fn (string $locale): string => $this->link(
                (string) config("locales.supported.{$locale}.label"),
                $this->pages->url('home', [], $locale),
                'The home page. Pricing, the free tools and the glossary are translated too; the documentation is in English.',
            ),
            array_values(array_diff($this->pages->locales('home'), [PublicPages::default()])),
        ));

        return implode("\n\n", array_filter($blocks))."\n";
    }

    /**
     * What a reader should know before following a link, limits included.
     *
     * @return list<string>
     */
    private function facts(string $name): array
    {
        $free = array_map(fn (int $limit): string => number_format($limit), $this->limits->free());

        return [
            'Ingest: OTLP over HTTP, as JSON or protobuf, for logs, traces and metrics. OTLP over gRPC is not supported.',
            'Also included: exceptions grouped into issues, threshold alerts, and HTTP uptime checks.',
            'Agents: a remote MCP server at '.StructuredData::url('mcp').', read-only, signed in with OAuth.',
            "Licence: source-available under FSL-1.1-ALv2, which is not an open source licence. Internal use is permitted; offering {$name} to others as a competing commercial product or service is not. Each release becomes Apache 2.0 two years after it is published.",
            'Self-hosting: free, with no plan and no usage allowance. It needs ClickHouse 26.2 or newer.',
            "Hosted Free plan, per team: {$free['projectsPerTeam']} projects, {$free['membersPerTeam']} members, {$free['eventsPerDay']} log records and spans a day, {$free['metricPointsPerDay']} metric data points a day, {$free['alertRulesPerTeam']} alert rules, {$free['retentionDays']}-day retention. Going over an allowance is reported, not blocked. The one enforced limit is {$free['requestsPerMinute']} ingest requests a minute per API key, answered with a retryable 429.",
            'There is no paid plan to buy online; anything larger is arranged by contact.',
            'Limits: one ClickHouse node, with no replication and no built-in backup. Dashboards hold metric charts only. There are no on-call schedules, escalation or saved searches.',
        ];
    }

    /**
     * @param  array<int, string>  $links
     */
    private function section(string $heading, array $links): ?string
    {
        return $links === [] ? null : "## {$heading}\n\n".implode("\n", $links);
    }

    private function link(string $name, string $url, ?string $description): string
    {
        $description = Str::squish((string) $description);

        return '- ['.Str::squish($name).']('.StructuredData::canonical($url).')'.($description === '' ? '' : ': '.$description);
    }
}
