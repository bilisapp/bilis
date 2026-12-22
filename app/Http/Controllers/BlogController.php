<?php

namespace App\Http\Controllers;

use App\Services\Blog\BlogPost;
use App\Services\Blog\BlogRepository;
use App\Services\Seo\StructuredData;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The public blog, rendered from `resources/blog/*.md`, in the language of the
 * route (`SetPublicLocale`).
 */
class BlogController extends Controller
{
    /**
     * How many h2/h3 headings a post needs before it is worth a contents
     * list. Below this the list is longer than the scrolling it saves.
     */
    private const TOC_MINIMUM_HEADINGS = 4;

    public function __construct(private readonly BlogRepository $posts) {}

    /**
     * Every post, newest first.
     */
    public function index(): View
    {
        return view('blog.index', ['posts' => $this->posts->posts(app()->getLocale())]);
    }

    /**
     * The Atom feed.
     *
     * Entries carry the whole post, not a teaser: the blog is a handful of
     * essays a year, and a reader who subscribed asked to read them.
     */
    public function feed(): HttpResponse
    {
        $locale = app()->getLocale();
        $posts = $this->posts->posts($locale);

        return response()
            ->view('blog.feed', [
                'posts' => $posts,
                'updated' => $this->posts->updatedAt($locale),
                'entries' => array_map(
                    fn (BlogPost $post): string => trim(view('blog.feed-entry', [
                        'post' => $post,
                        'rendered' => $this->posts->render($post),
                    ])->render()),
                    $posts,
                ),
            ])
            ->header('Content-Type', 'application/atom+xml; charset=utf-8');
    }

    /**
     * One post.
     */
    public function show(string $post): View
    {
        $found = $this->posts->find($post, app()->getLocale());

        if ($found === null) {
            throw new NotFoundHttpException;
        }

        $rendered = $this->posts->render($found);
        $contents = $rendered->contents($found->faq, __('public/chrome.faq_heading'));

        return view('blog.show', [
            'post' => $found,
            'rendered' => $rendered,
            'neighbours' => $this->posts->neighbours($found),
            'toc' => count($contents) >= self::TOC_MINIMUM_HEADINGS ? $contents : [],
            'structuredData' => $this->structuredData($found),
        ]);
    }

    /**
     * The post and its place on the site, as schema.org nodes.
     *
     * @return list<array<string, mixed>>
     */
    private function structuredData(BlogPost $post): array
    {
        $url = StructuredData::canonical($post->url());

        return [
            array_filter([
                '@type' => 'BlogPosting',
                '@id' => $url.'#article',
                'headline' => $post->title,
                'description' => $post->description,
                'url' => $url,
                'mainEntityOfPage' => $url,
                'datePublished' => $post->date->toDateString(),
                'dateModified' => $post->updated?->toDateString(),
                'inLanguage' => StructuredData::language(),
                'author' => $post->author === null ? null : ['@type' => 'Person', 'name' => $post->author],
                'publisher' => ['@id' => StructuredData::organizationId()],
                'isPartOf' => ['@id' => StructuredData::websiteId()],
            ], fn (mixed $value): bool => $value !== null),
            StructuredData::breadcrumbs([
                ['name' => (string) config('app.name', 'Bilis'), 'url' => StructuredData::canonical(public_route('home'))],
                ['name' => __('public/blog.name'), 'url' => StructuredData::canonical(public_route('blog.index'))],
                ['name' => $post->title, 'url' => $url],
            ]),
        ];
    }
}
