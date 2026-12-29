<?php

namespace App\Http\Controllers;

use App\Services\Blog\BlogRepository;
use App\Services\Docs\DocsRepository;
use App\Services\Glossary\GlossaryRepository;
use App\Services\Localization\PublicMenu;
use App\Services\Localization\PublicPages;
use App\Services\Seo\LlmsText;
use App\Services\Seo\StructuredData;
use App\Services\Tools\ToolCatalog;
use Closure;
use DateTimeInterface;
use Illuminate\Http\Response;

/**
 * The files crawlers and language models look for at the root: the sitemap,
 * the robots.txt that points at it, and llms.txt.
 *
 * They are rendered rather than static files so the absolute URLs follow
 * `app.url`: a self-hosted instance advertises its own origin, not bilis.app.
 * Only public, indexable pages are listed — never the app or its auth screens,
 * which carry `noindex` (see `resources/views/app.blade.php`).
 */
class SitemapController extends Controller
{
    public function __construct(private readonly PublicPages $pages) {}

    public function sitemap(BlogRepository $blog, DocsRepository $docs, GlossaryRepository $glossary): Response
    {
        $urls = [
            ...$this->entries('home'),
            ...$this->entries('features'),
            ...array_merge(...array_map(
                fn (array $feature): array => $this->entries($feature['page']),
                array_merge(...array_values(PublicMenu::features())),
            )),
            ...$this->entries('pricing'),
            ...$this->entries('contact.show'),
            ...$this->entries('compare.datadog'),
            ...$this->entries('tools.index'),
        ];

        foreach (ToolCatalog::all() as $tool) {
            array_push($urls, ...$this->entries($tool['route']));
        }

        array_push($urls, ...$this->entries('glossary.index'));

        foreach ($glossary->entries() as $entry) {
            array_push($urls, ...$this->entries(
                'glossary.show',
                ['term' => $entry->slug],
                fn (string $locale): ?DateTimeInterface => $glossary->find($entry->slug, $locale)?->updated,
            ));
        }

        array_push($urls, ...$this->entries('blog.index'));

        foreach ($blog->posts() as $post) {
            array_push($urls, ...$this->entries(
                'blog.show',
                ['post' => $post->slug],
                fn (string $locale): ?DateTimeInterface => $blog->find($post->slug, $locale)?->lastChanged(),
            ));
        }

        foreach ($docs->sections() as $section) {
            foreach ($section->pages as $page) {
                array_push($urls, ...$this->entries(
                    'docs.show',
                    ['section' => $page->section, 'page' => $page->slug],
                    fn (): ?DateTimeInterface => $page->updated,
                ));
            }
        }

        array_push($urls, ...$this->entries('terms'), ...$this->entries('privacy'));

        return response()
            ->view('sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=utf-8');
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow:',
            '',
            'Sitemap: '.StructuredData::canonical(route('sitemap')),
        ];

        return response(implode(PHP_EOL, $lines).PHP_EOL)
            ->header('Content-Type', 'text/plain; charset=utf-8');
    }

    public function llms(LlmsText $llms): Response
    {
        return response($llms->render())
            ->header('Content-Type', 'text/plain; charset=utf-8');
    }

    /**
     * The IndexNow key file, which proves to search engines that a submission
     * for this host is ours (`indexnow:submit`). The key is public by design.
     */
    public function indexNowKey(string $key): Response
    {
        abort_unless($key === config('services.indexnow.key'), 404);

        return response($key)
            ->header('Content-Type', 'text/plain; charset=utf-8');
    }

    /**
     * One `<url>` per language a page exists in, each listing all of them.
     *
     * `lastmod` is only ever a date the content itself declares: a guessed one
     * teaches a crawler to ignore them all.
     *
     * @param  array<string, string>  $params
     * @param  (Closure(string): ?DateTimeInterface)|null  $lastmod  the date for a locale
     * @return list<array{loc: string, lastmod: ?string, alternates: array<string, string>}>
     */
    private function entries(string $page, array $params = [], ?Closure $lastmod = null): array
    {
        $alternates = array_map(StructuredData::canonical(...), $this->pages->alternates($page, $params));

        return array_map(fn (string $locale): array => [
            'loc' => StructuredData::canonical($this->pages->url($page, $params, $locale)),
            'lastmod' => $lastmod === null ? null : $lastmod($locale)?->format('Y-m-d'),
            'alternates' => $alternates,
        ], $this->pages->locales($page, $params));
    }
}
