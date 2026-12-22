<?php

declare(strict_types=1);

use App\Services\Blog\BlogRepository;
use App\Services\Markdown\MarkdownRenderer;
use App\Services\Seo\StructuredData;
use Illuminate\Support\Facades\File;
use Tests\Support\JsonLd;

use function Pest\Laravel\get;

/**
 * Point the container's blog repository at a scratch directory and write the
 * given `{filename => contents}` posts into it.
 *
 * @param  array<string, string>  $files
 */
function blogFixture(array $files): string
{
    $directory = base_path('tests/tmp/blog-'.uniqid());

    File::ensureDirectoryExists($directory);

    foreach ($files as $name => $contents) {
        File::put($directory.'/'.$name, $contents);
    }

    app()->instance(BlogRepository::class, new BlogRepository(app(MarkdownRenderer::class), $directory));

    return $directory;
}

afterEach(function () {
    File::deleteDirectory(base_path('tests/tmp'));
});

it('lists the posts newest first', function () {
    blogFixture([
        '2026-01-02-older.md' => "---\ntitle: The older post\ndate: 2026-01-02\n---\n\nOld.\n",
        '2026-03-04-newer.md' => "---\ntitle: The newer post\ndate: 2026-03-04\n---\n\nNew.\n",
    ]);

    $titles = array_map(fn ($post) => $post->title, app(BlogRepository::class)->posts());

    expect($titles)->toBe(['The newer post', 'The older post']);

    $body = get(route('blog.index'))->assertOk()->getContent();

    expect(strpos($body, 'The newer post'))->toBeLessThan(strpos($body, 'The older post'));
});

it('renders the real posts on the index, newest first', function () {
    $posts = app(BlogRepository::class)->posts();

    expect($posts)->not->toBeEmpty();

    $dates = array_map(fn ($post) => $post->date->timestamp, $posts);
    $sorted = $dates;
    rsort($sorted);

    expect($dates)->toBe($sorted);

    get(route('blog.index'))
        ->assertOk()
        ->assertSee('Notes on building Bilis')
        ->assertSee($posts[0]->title)
        ->assertSee($posts[0]->url(), false);
});

it('renders a post from its markdown', function () {
    blogFixture([
        '2026-05-06-a-post.md' => <<<'MD'
            ---
            title: A post about ingest
            description: What the endpoint answers.
            date: 2026-05-06
            author: Samuel Vrablik
            ---

            ## The never-400 contract

            Ingest answers `202` with a count.

            ```json
            { "accepted": 997, "skipped": 3 }
            ```
            MD,
    ]);

    get(route('blog.show', ['post' => 'a-post']))
        ->assertOk()
        ->assertSee('A post about ingest')
        ->assertSee('<h2>', false)
        ->assertSee('The never-400 contract')
        ->assertSee('id="the-never-400-contract"', false)
        ->assertSee('<pre><code class="language-json">', false)
        ->assertSee('docs-prose', false);
});

it('drives the page title, description and social tags from the front matter', function () {
    blogFixture([
        '2026-05-06-a-post.md' => "---\ntitle: A post about ingest\ndescription: What the endpoint answers.\ndate: 2026-05-06\nauthor: Samuel Vrablik\n---\n\nBody.\n",
    ]);

    $response = get(route('blog.show', ['post' => 'a-post']))
        ->assertOk()
        ->assertSee('Samuel Vrablik')
        ->assertSee('6 May 2026');

    expect(html($response))
        ->toContain('<title>A post about ingest — '.config('app.name').'</title>')
        ->toContain('<meta name="description" content="What the endpoint answers.">')
        ->toContain('<meta property="og:title" content="A post about ingest — '.config('app.name').'">');
});

it('offers the feed for autodiscovery on the blog and nowhere else', function () {
    $tag = 'rel="alternate" type="application/atom+xml"';

    expect(html(get(route('blog.index'))->assertOk()))
        ->toContain($tag)
        ->toContain(route('blog.feed'));

    expect(html(get(route('home'))->assertOk()))->not->toContain($tag);
});

it('links the older and newer post from a post', function () {
    blogFixture([
        '2026-01-02-older.md' => "---\ntitle: The older post\ndate: 2026-01-02\n---\n\nOld.\n",
        '2026-02-03-middle.md' => "---\ntitle: The middle post\ndate: 2026-02-03\n---\n\nMid.\n",
        '2026-03-04-newer.md' => "---\ntitle: The newer post\ndate: 2026-03-04\n---\n\nNew.\n",
    ]);

    get(route('blog.show', ['post' => 'middle']))
        ->assertOk()
        ->assertSee('Older')
        ->assertSee('Newer')
        ->assertSee(route('blog.show', ['post' => 'older']), false)
        ->assertSee(route('blog.show', ['post' => 'newer']), false);

    // The newest post has nothing newer than it.
    get(route('blog.show', ['post' => 'newer']))->assertOk()->assertDontSee('>Newer<', false);
});

it('shows a table of contents only when the post is long enough to need one', function () {
    $short = "---\ntitle: Short\ndate: 2026-01-01\n---\n\n## One\n\nText.\n\n## Two\n\nText.\n";
    $long = $short;

    foreach (['Three', 'Four', 'Five'] as $heading) {
        $long .= "\n## {$heading}\n\nText.\n";
    }

    blogFixture(['2026-01-01-short.md' => $short, '2026-01-02-long.md' => $long]);

    get(route('blog.show', ['post' => 'short']))->assertOk()->assertDontSee('On this page');
    get(route('blog.show', ['post' => 'long']))->assertOk()->assertSee('On this page')->assertSee('#five', false);
});

it('404s for an unknown post', function () {
    get('/blog/no-such-post')->assertNotFound();
});

it('keeps a draft off the index, out of the feed and behind a 404', function () {
    blogFixture([
        '2026-01-02-published.md' => "---\ntitle: The published post\ndate: 2026-01-02\n---\n\nOut.\n",
        '2026-03-04-in-progress.md' => "---\ntitle: The unfinished post\ndate: 2026-03-04\ndraft: true\n---\n\nNot yet.\n",
    ]);

    expect(app(BlogRepository::class)->find('in-progress'))->toBeNull();

    get(route('blog.index'))->assertOk()->assertSee('The published post')->assertDontSee('The unfinished post');
    get(route('blog.feed'))->assertOk()->assertDontSee('The unfinished post');
    get(route('blog.show', ['post' => 'in-progress']))->assertNotFound();
});

it('serves a well-formed atom feed', function () {
    blogFixture([
        '2026-05-06-a-post.md' => "---\ntitle: A post about ingest\ndescription: What the endpoint answers.\ndate: 2026-05-06\nauthor: Samuel Vrablik\n---\n\n## A heading\n\nBody with a <tag> & an ampersand.\n",
    ]);

    $response = get(route('blog.feed'))->assertOk();

    $response->assertHeader('Content-Type', 'application/atom+xml; charset=utf-8');

    $previous = libxml_use_internal_errors(true);
    $xml = simplexml_load_string((string) $response->getContent());
    $errors = libxml_get_errors();
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    expect($errors)->toBe([])
        ->and($xml)->not->toBeFalse();

    /** @var SimpleXMLElement $xml */
    expect((string) $xml->title)->toBe(config('app.name').' blog')
        ->and((string) $xml->id)->toBe(route('blog.index'))
        ->and((string) $xml->updated)->not->toBe('');

    $self = null;
    $alternate = null;

    foreach ($xml->link as $link) {
        match ((string) $link['rel']) {
            'self' => $self = (string) $link['href'],
            'alternate' => $alternate = (string) $link['href'],
            default => null,
        };
    }

    expect($self)->toBe(route('blog.feed'))
        ->and($alternate)->toBe(route('blog.index'));

    expect($xml->entry)->toHaveCount(1);

    $entry = $xml->entry[0];

    expect((string) $entry->title)->toBe('A post about ingest')
        ->and((string) $entry->id)->toBe(route('blog.show', ['post' => 'a-post']))
        ->and((string) $entry->author->name)->toBe('Samuel Vrablik')
        ->and((string) $entry->summary)->toBe('What the endpoint answers.')
        ->and((string) $entry->published)->toBe('2026-05-06T00:00:00+00:00')
        ->and((string) $entry->updated)->toBe('2026-05-06T00:00:00+00:00');

    // The content is escaped HTML, and survives the round trip as markup.
    expect((string) $entry->content['type'])->toBe('html')
        ->and((string) $entry->content)->toContain('<h2>')
        ->and((string) $entry->content)->toContain('&amp; an ampersand');
});

/**
 * A post with everything the front matter can carry.
 */
function fullPostFixture(): void
{
    blogFixture([
        '2026-05-06-a-post.md' => <<<'MD'
            ---
            title: A post about ingest
            description: What the endpoint answers.
            answer: Ingest answers 202 & counts what it skipped.
            date: 2026-05-06
            updated: 2026-07-08
            author: Samuel Vrablik
            faq:
              - q: Does it return 400?
                a: No, never <for a bad record>.
            ---

            ## One

            Body.

            ## Two

            Body.

            ## Three

            Body.
            MD,
        '2026-06-01-newer.md' => "---\ntitle: A newer post\ndate: 2026-06-01\n---\n\nBody.\n",
    ]);
}

it('leads with the answer instead of the description, and keeps the description in the meta tags', function () {
    fullPostFixture();

    $html = html(get(route('blog.show', ['post' => 'a-post']))->assertOk());

    expect($html)->toContain('Ingest answers 202 &amp; counts what it skipped.</p>')
        ->not->toContain('What the endpoint answers.</p>')
        ->toContain('<meta name="description" content="What the endpoint answers.">')
        ->toContain('<time datetime="2026-07-08">8 Jul 2026</time>');
});

it('prints the questions after the prose and lists them in the contents', function () {
    fullPostFixture();

    $html = html(get(route('blog.show', ['post' => 'a-post']))->assertOk());

    expect($html)->toContain('Does it return 400?')
        ->toContain('No, never &lt;for a bad record&gt;.')
        // Three headings in the prose; the questions make the fourth.
        ->toContain('On this page')
        ->toContain('href="#faq"')
        ->and(substr_count($html, 'aria-current="page"'))
        ->toBe(substr_count(html(get(route('blog.index'))), 'aria-current="page"'));

    expect(strpos($html, 'id="faq"'))->toBeGreaterThan(strpos($html, 'id="three"'));
});

it('serves the same post from the cached index', function () {
    fullPostFixture();

    app(BlogRepository::class)->posts();
    $post = app(BlogRepository::class)->find('a-post');

    expect($post?->answer)->toBe('Ingest answers 202 & counts what it skipped.')
        ->and($post?->faq)->toBe([['q' => 'Does it return 400?', 'a' => 'No, never <for a bad record>.']])
        ->and($post?->updated?->toDateString())->toBe('2026-07-08');
});

it('describes a post as structured data', function () {
    fullPostFixture();
    config(['app.url' => 'https://bilis.example.com']);

    $nodes = JsonLd::nodes(html(get(route('blog.show', ['post' => 'a-post']))));
    $url = 'https://bilis.example.com/blog/a-post';

    expect($nodes['BlogPosting'])->toMatchArray([
        'headline' => 'A post about ingest',
        'description' => 'What the endpoint answers.',
        'mainEntityOfPage' => $url,
        'datePublished' => '2026-05-06',
        'dateModified' => '2026-07-08',
        'inLanguage' => 'en',
        'author' => ['@type' => 'Person', 'name' => 'Samuel Vrablik'],
        'publisher' => ['@id' => StructuredData::organizationId()],
        'isPartOf' => ['@id' => StructuredData::websiteId()],
    ])
        ->and(array_column($nodes['BreadcrumbList']['itemListElement'], 'item'))
        ->toBe(['https://bilis.example.com', 'https://bilis.example.com/blog', $url])
        ->and($nodes['FAQPage']['mainEntity'][0]['name'])->toBe('Does it return 400?');

    // A post nobody updated claims no modification date.
    expect(JsonLd::nodes(html(get(route('blog.show', ['post' => 'newer']))))['BlogPosting'])
        ->not->toHaveKey('dateModified')
        ->not->toHaveKey('author');
});

it('carries the answer, the questions and the declared update into the feed', function () {
    fullPostFixture();

    $xml = simplexml_load_string((string) get(route('blog.feed'))->assertOk()->getContent());

    expect($xml)->not->toBeFalse();

    /** @var SimpleXMLElement $xml */
    $entry = $xml->entry[1];

    expect((string) $entry->content)->toStartWith('<p>Ingest answers 202 &amp; counts what it skipped.</p>')
        ->toContain('<dt>Does it return 400?</dt>')
        ->toContain('<dd>No, never &lt;for a bad record&gt;.</dd>')
        ->and((string) $entry->published)->toBe('2026-05-06T00:00:00+00:00')
        ->and((string) $entry->updated)->toBe('2026-07-08T00:00:00+00:00')
        // An older post updated last is what moves the feed.
        ->and((string) $xml->updated)->toBe('2026-07-08T00:00:00+00:00');
});

it('gives every published post an answer and questions that stand alone', function () {
    foreach (app(BlogRepository::class)->posts() as $post) {
        expect(str_word_count((string) $post->answer, 0, '0..9'))->toBeGreaterThan(35, $post->slug)
            ->and(count($post->faq))->toBeGreaterThanOrEqual(3, $post->slug);
    }
});

it('keeps the blog free of the inertia bundle', function () {
    $content = get(route('blog.index'))->getContent();

    expect($content)->not->toContain('data-page=')
        ->and($content)->not->toContain('resources/js/app.ts');
});
