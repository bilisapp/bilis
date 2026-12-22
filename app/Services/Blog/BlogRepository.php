<?php

namespace App\Services\Blog;

use App\Services\Localization\PublicPages;
use App\Services\Markdown\FrontMatter;
use App\Services\Markdown\MarkdownRenderer;
use App\Services\Markdown\RenderedMarkdown;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

/**
 * Reads the blog from `resources/blog`.
 *
 * One markdown file per post, named `{yyyy-mm-dd}-{slug}.md`, with the same
 * small front matter block the docs use — plus an optional `draft: true`,
 * which keeps a file in the repository and off the site. Posts are reviewed
 * in pull requests and deploy with the application: there is no posts table
 * and no admin.
 *
 * English posts live at the top of the directory and a translation in a folder
 * named after its locale, under the same file name:
 * `resources/blog/de/2026-08-31-bilis-traces-itself.md`. A post a locale has
 * not translated is absent there rather than silently served in English.
 */
class BlogRepository
{
    private const CACHE_TTL_SECONDS = 3600;

    private const DEFAULT_LOCALE = 'en';

    private readonly string $directory;

    public function __construct(
        private readonly MarkdownRenderer $renderer,
        ?string $directory = null,
    ) {
        $this->directory = $directory ?? resource_path('blog');
    }

    /**
     * Every published post in a locale, newest first.
     *
     * @return array<int, BlogPost>
     */
    public function posts(string $locale = self::DEFAULT_LOCALE): array
    {
        /*
         * Cached as plain arrays rather than serialized objects, for the same
         * reason the docs nav is: the database cache store refuses to
         * unserialize objects, and primitives survive class renames.
         */

        /** @var array<int, array{slug: string, title: string, description: ?string, date: string, author: ?string, path: string, answer: ?string, faq: list<array{q: string, a: string}>, updated: ?string}> $posts */
        $posts = Cache::memo()->remember(
            'blog:index:v4:'.$locale.':'.$this->signature($locale),
            self::CACHE_TTL_SECONDS,
            fn (): array => array_map(
                fn (BlogPost $post): array => [
                    'slug' => $post->slug,
                    'title' => $post->title,
                    'description' => $post->description,
                    'date' => $post->date->toDateString(),
                    'author' => $post->author,
                    'path' => $post->path,
                    'answer' => $post->answer,
                    'faq' => $post->faq,
                    'updated' => $post->updated?->toDateString(),
                ],
                $this->scan($locale),
            ),
        );

        return array_map(
            fn (array $post): BlogPost => new BlogPost(
                slug: (string) $post['slug'],
                title: (string) $post['title'],
                description: $post['description'] !== null ? (string) $post['description'] : null,
                date: Carbon::parse((string) $post['date']),
                author: $post['author'] !== null ? (string) $post['author'] : null,
                path: (string) $post['path'],
                answer: $post['answer'] !== null ? (string) $post['answer'] : null,
                faq: $post['faq'],
                updated: $post['updated'] !== null ? Carbon::parse((string) $post['updated']) : null,
                locale: $locale,
            ),
            $posts,
        );
    }

    /**
     * Find a post by its slug.
     */
    public function find(string $slug, string $locale = self::DEFAULT_LOCALE): ?BlogPost
    {
        foreach ($this->posts($locale) as $post) {
            if ($post->slug === $slug) {
                return $post;
            }
        }

        return null;
    }

    /**
     * The posts either side of this one in the archive of its language.
     *
     * The list runs newest first, so the neighbours are named by age rather
     * than by direction: "previous" would mean the opposite thing depending
     * on whether you are thinking about the list or about time.
     *
     * @return array{newer: ?BlogPost, older: ?BlogPost}
     */
    public function neighbours(BlogPost $post): array
    {
        $posts = $this->posts($post->locale);

        foreach ($posts as $index => $candidate) {
            if ($candidate->is($post)) {
                return [
                    'newer' => $posts[$index - 1] ?? null,
                    'older' => $posts[$index + 1] ?? null,
                ];
            }
        }

        return ['newer' => null, 'older' => null];
    }

    /**
     * When the blog as a whole last changed — the latest date any post was
     * published or marked as updated, or now for an empty blog, because a
     * feed still needs an `updated` element.
     */
    public function updatedAt(string $locale = self::DEFAULT_LOCALE): Carbon
    {
        $latest = null;

        foreach ($this->posts($locale) as $post) {
            if ($latest === null || $post->lastChanged()->greaterThan($latest)) {
                $latest = $post->lastChanged();
            }
        }

        return $latest ?? Carbon::now();
    }

    /**
     * Render a post to HTML, caching against the file's modification time and,
     * for a translation, the set of pages its links can point at.
     */
    public function render(BlogPost $post): RenderedMarkdown
    {
        $key = 'blog:post:v3:'.md5(implode(':', [
            app(PublicPages::class)->fingerprint($post->locale),
            $post->path,
            File::lastModified($post->path) ?: 0,
        ]));

        /** @var array{html: string, toc: array<int, array{id: string, title: string, level: int}>} $rendered */
        $rendered = Cache::remember(
            $key,
            self::CACHE_TTL_SECONDS,
            function () use ($post): array {
                $doc = $this->renderer->render(FrontMatter::parse(File::get($post->path))['body'], $post->locale);

                return ['html' => $doc->html, 'toc' => $doc->tableOfContents];
            },
        );

        return new RenderedMarkdown(html: $rendered['html'], tableOfContents: $rendered['toc']);
    }

    /**
     * Read every published post of a locale, newest first.
     *
     * @return array<int, BlogPost>
     */
    private function scan(string $locale): array
    {
        $posts = [];

        foreach ($this->files($locale) as $path) {
            $name = basename($path, '.md');
            ['attributes' => $attributes, 'faq' => $faq] = FrontMatter::parse(File::get($path));

            /*
             * `draft: true` keeps a post in the repository and out of the
             * site — off the index, out of the feed, and a 404 by URL. A
             * draft is finished by deleting one line, so there is no second
             * place for a post to live while it is being written.
             */
            if ($this->isDraft($attributes)) {
                continue;
            }

            /*
             * The filename carries the date so the directory sorts itself and
             * two posts cannot collide on a slug; front matter may still
             * override it.
             */
            $slug = preg_replace('/^\d{4}-\d{2}-\d{2}-/', '', $name) ?? $name;
            $date = $attributes['date'] ?? substr($name, 0, 10);

            $posts[] = new BlogPost(
                slug: $slug,
                title: $attributes['title'] ?? str_replace('-', ' ', ucfirst($slug)),
                description: $attributes['description'] ?? null,
                date: Carbon::parse($date),
                author: $attributes['author'] ?? null,
                path: $path,
                answer: $attributes['answer'] ?? null,
                faq: $faq,
                updated: isset($attributes['updated']) ? Carbon::parse($attributes['updated']) : null,
                locale: $locale,
            );
        }

        usort($posts, fn (BlogPost $a, BlogPost $b): int => [$b->date->timestamp, $b->slug] <=> [$a->date->timestamp, $a->slug]);

        return $posts;
    }

    /**
     * Whether a post's front matter marks it as a draft.
     *
     * @param  array<string, string>  $attributes
     */
    private function isDraft(array $attributes): bool
    {
        return in_array(strtolower(trim($attributes['draft'] ?? 'false')), ['true', '1', 'yes'], true);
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
