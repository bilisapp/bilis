<?php

namespace App\Services\Blog;

use App\Services\Localization\PublicPages;
use Illuminate\Support\Carbon;

/**
 * One markdown file under `resources/blog`, described by its front matter.
 */
class BlogPost
{
    /**
     * @param  list<array{q: string, a: string}>  $faq
     */
    public function __construct(
        public readonly string $slug,
        public readonly string $title,
        public readonly ?string $description,
        public readonly Carbon $date,
        public readonly ?string $author,
        public readonly string $path,
        public readonly ?string $answer = null,
        public readonly array $faq = [],
        public readonly ?Carbon $updated = null,
        public readonly string $locale = 'en',
    ) {}

    /**
     * When the post last changed in a way worth telling a reader about.
     */
    public function lastChanged(): Carbon
    {
        return $this->updated ?? $this->date;
    }

    /**
     * The public URL this post is served from, in its own language.
     */
    public function url(): string
    {
        return route(PublicPages::routeName('blog.show', $this->locale), ['post' => $this->slug]);
    }

    /**
     * A date as the blog prints it, in the current language.
     */
    public function displayDate(Carbon $date): string
    {
        return $date->isoFormat((string) config('locales.supported.'.app()->getLocale().'.date', 'll'));
    }

    /**
     * Whether this post is the one currently being rendered.
     */
    public function is(?self $other): bool
    {
        return $other !== null && $other->slug === $this->slug;
    }
}
