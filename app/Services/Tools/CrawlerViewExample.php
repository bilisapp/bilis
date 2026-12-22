<?php

namespace App\Services\Tools;

/**
 * The page the crawler view shows before anyone has asked for one.
 *
 * Made up here and never fetched: the empty shell of a single-page app, the
 * case the tool exists to catch. The view labels it as an example.
 */
final class CrawlerViewExample
{
    public const URL = 'https://example.com/pricing';

    public static function view(): CrawlerView
    {
        $text = fn (string $key): string => e(ToolText::line("crawler-view.example.{$key}"));

        $html = <<<HTML
            <!doctype html>
            <html lang="{$text('lang')}">
            <head>
                <title>{$text('title')}</title>
                <script type="module" src="/assets/app.js"></script>
            </head>
            <body>
                <div id="root"></div>
                <noscript>{$text('noscript')}</noscript>
            </body>
            </html>
            HTML;

        return CrawlerView::from(new FetchedPage(
            requestedUrl: self::URL,
            finalUrl: self::URL,
            status: 200,
            contentType: 'text/html; charset=utf-8',
            robotsHeader: '',
            redirects: [],
            html: $html,
            bytes: strlen($html),
            truncated: false,
            elapsedMs: 0,
        ));
    }
}
