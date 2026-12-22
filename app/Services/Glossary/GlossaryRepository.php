<?php

namespace App\Services\Glossary;

use App\Services\Localization\PublicPages;
use App\Services\Markdown\FrontMatter;
use App\Services\Markdown\MarkdownRenderer;
use App\Services\Markdown\RenderedMarkdown;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Reads the glossary from `resources/glossary`.
 *
 * One markdown file per term, named `{slug}.md`. English lives at the top of
 * the directory and every other locale in a folder of its own, under the same
 * slugs: `resources/glossary/de/otlp.md`. A term a locale has not translated
 * is absent there rather than silently served in English.
 */
class GlossaryRepository
{
    private const CACHE_TTL_SECONDS = 3600;

    private const DEFAULT_LOCALE = 'en';

    private readonly string $directory;

    public function __construct(
        private readonly MarkdownRenderer $renderer,
        ?string $directory = null,
    ) {
        $this->directory = $directory ?? resource_path('glossary');
    }

    /**
     * Every term in a locale, in alphabetical order.
     *
     * @return array<int, GlossaryEntry>
     */
    public function entries(string $locale = self::DEFAULT_LOCALE): array
    {
        /*
         * Cached as plain arrays rather than serialized objects, like the blog
         * index: the database cache store refuses to unserialize objects.
         */

        /** @var list<array{slug: string, term: string, title: string, description: string, answer: string, updated: ?string, related: list<string>, resources: list<string>, faq: list<array{q: string, a: string}>, path: string}> $entries */
        $entries = Cache::memo()->remember(
            'glossary:index:v1:'.$locale.':'.$this->signature($locale),
            self::CACHE_TTL_SECONDS,
            fn (): array => $this->scan($locale),
        );

        return array_map(
            fn (array $entry): GlossaryEntry => new GlossaryEntry(
                slug: $entry['slug'],
                term: $entry['term'],
                title: $entry['title'],
                description: $entry['description'],
                answer: $entry['answer'],
                updated: $entry['updated'] !== null ? Carbon::parse($entry['updated']) : null,
                related: $entry['related'],
                resources: $entry['resources'],
                faq: $entry['faq'],
                path: $entry['path'],
                locale: $locale,
            ),
            $entries,
        );
    }

    /**
     * Find a term by its slug.
     */
    public function find(string $slug, string $locale = self::DEFAULT_LOCALE): ?GlossaryEntry
    {
        foreach ($this->entries($locale) as $entry) {
            if ($entry->slug === $slug) {
                return $entry;
            }
        }

        return null;
    }

    /**
     * The entries a term names as related, in the order it names them.
     *
     * @return array<int, GlossaryEntry>
     */
    public function related(GlossaryEntry $entry): array
    {
        return array_values(array_filter(array_map(
            fn (string $slug): ?GlossaryEntry => $this->find($slug, $entry->locale),
            $entry->related,
        )));
    }

    /**
     * Render an entry's body to HTML, caching against the file's modification
     * time and, for a translation, the set of pages its links can point at.
     */
    public function render(GlossaryEntry $entry): RenderedMarkdown
    {
        $key = 'glossary:entry:v2:'.md5(implode(':', [
            app(PublicPages::class)->fingerprint($entry->locale),
            $entry->path,
            File::lastModified($entry->path) ?: 0,
        ]));

        /** @var array{html: string, toc: array<int, array{id: string, title: string, level: int}>} $rendered */
        $rendered = Cache::remember(
            $key,
            self::CACHE_TTL_SECONDS,
            function () use ($entry): array {
                $doc = $this->renderer->render(FrontMatter::parse(File::get($entry->path))['body'], $entry->locale);

                return ['html' => $doc->html, 'toc' => $doc->tableOfContents];
            },
        );

        return new RenderedMarkdown(html: $rendered['html'], tableOfContents: $rendered['toc']);
    }

    /**
     * Read every entry of a locale from disk.
     *
     * @return list<array{slug: string, term: string, title: string, description: string, answer: string, updated: ?string, related: list<string>, resources: list<string>, faq: list<array{q: string, a: string}>, path: string}>
     */
    private function scan(string $locale): array
    {
        $entries = [];

        foreach ($this->files($locale) as $path) {
            ['attributes' => $attributes, 'faq' => $faq] = FrontMatter::parse(File::get($path));

            $slug = basename($path, '.md');
            $term = $attributes['term'] ?? str_replace('-', ' ', ucfirst($slug));

            $entries[] = [
                'slug' => $slug,
                'term' => $term,
                'title' => $attributes['title'] ?? $term,
                'description' => $attributes['description'] ?? '',
                'answer' => $attributes['answer'] ?? '',
                'updated' => $attributes['updated'] ?? null,
                'related' => $this->list($attributes['related'] ?? ''),
                'resources' => $this->list($attributes['resources'] ?? ''),
                'faq' => $faq,
                'path' => $path,
            ];
        }

        usort($entries, fn (array $a, array $b): int => strcasecmp(Str::ascii($a['term']), Str::ascii($b['term'])));

        return $entries;
    }

    /**
     * Split a comma-separated front matter value.
     *
     * @return list<string>
     */
    private function list(string $value): array
    {
        return array_values(array_filter(array_map(trim(...), explode(',', $value)), fn (string $item): bool => $item !== ''));
    }

    /**
     * The markdown files of one locale; a leading underscore keeps a file out,
     * and so does a translation without its English original, which is where
     * `x-default` and every fallback link would point.
     *
     * @return list<string>
     */
    private function files(string $locale): array
    {
        $directory = $locale === self::DEFAULT_LOCALE ? $this->directory : $this->directory.'/'.$locale;

        if (preg_match('/^[A-Za-z]{2,3}([_-][A-Za-z]{2,4})?$/', $locale) !== 1 || ! File::isDirectory($directory)) {
            return [];
        }

        $paths = [];

        foreach (File::files($directory) as $file) {
            if ($file->getExtension() === 'md' && ! str_starts_with($file->getBasename(), '_')
                && File::exists($this->directory.'/'.$file->getBasename())) {
                $paths[] = $file->getPathname();
            }
        }

        return $paths;
    }

    /**
     * A fingerprint of one locale's files, so the index cache follows edits.
     */
    private function signature(string $locale): string
    {
        return md5(implode('|', array_map(
            fn (string $path): string => $path.':'.File::lastModified($path),
            $this->files($locale),
        )));
    }
}
