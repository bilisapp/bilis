<?php

namespace App\Services\Glossary;

use App\Services\Localization\PublicPages;
use Illuminate\Support\Carbon;

/**
 * One markdown file under `resources/glossary`, described by its front matter.
 */
class GlossaryEntry
{
    /**
     * @param  string  $title  The question the page answers, which is also its H1.
     * @param  string  $answer  The definition, as plain text.
     * @param  list<string>  $related  Slugs of related terms.
     * @param  list<string>  $resources  Root-relative paths of related tools and docs pages.
     * @param  list<array{q: string, a: string}>  $faq
     */
    public function __construct(
        public readonly string $slug,
        public readonly string $term,
        public readonly string $title,
        public readonly string $description,
        public readonly string $answer,
        public readonly ?Carbon $updated,
        public readonly array $related,
        public readonly array $resources,
        public readonly array $faq,
        public readonly string $path,
        public readonly string $locale = 'en',
    ) {}

    /**
     * The public URL this entry is served from, in its own language.
     */
    public function url(): string
    {
        return route(PublicPages::routeName('glossary.show', $this->locale), ['term' => $this->slug]);
    }
}
