<?php

namespace App\Services\Markdown;

use App\Services\Localization\PublicPages;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalink;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\Node\Block\Document;
use League\CommonMark\Node\Node;
use League\CommonMark\Node\StringContainerInterface;
use League\CommonMark\Parser\MarkdownParser;
use League\CommonMark\Renderer\HtmlRenderer;

/**
 * Turns a markdown body into HTML and the list of its own headings.
 *
 * Shared by the documentation and the blog: both are markdown files that
 * ship with the application and are rendered into `.docs-prose`, so both
 * want the same anchors, the same GitHub-flavoured tables and code fences,
 * and the same heading list. What each surface *does* with that list is its
 * own business — the docs render an "On this page" rail from it, a blog post
 * shows one only when it is long enough to earn it.
 *
 * Raw HTML is stripped rather than passed through: the content is ours, but
 * it has no reason to carry markup the design system cannot style.
 *
 * Translated content writes its internal links with the English path, and they
 * are pointed here at the same page in the content's language where one exists.
 */
class MarkdownRenderer
{
    /**
     * The heading levels collected into the returned heading list.
     *
     * @var array<int, int>
     */
    private const TOC_LEVELS = [2, 3];

    /**
     * One environment per locale, because the permalink title is configuration.
     *
     * @var array<string, array{parser: MarkdownParser, renderer: HtmlRenderer}>
     */
    private array $engines = [];

    /**
     * Render a markdown body written in `$locale`.
     */
    public function render(string $markdown, string $locale = 'en'): RenderedMarkdown
    {
        ['parser' => $parser, 'renderer' => $renderer] = $this->engines[$locale] ??= $this->engine($locale);

        $document = $parser->parse($markdown);
        $this->prepareImages($document);
        $this->localizeLinks($document, $locale);

        return new RenderedMarkdown(
            html: (string) $renderer->renderDocument($document),
            tableOfContents: $this->tableOfContents($document),
        );
    }

    /**
     * @return array{parser: MarkdownParser, renderer: HtmlRenderer}
     */
    private function engine(string $locale): array
    {
        $environment = new Environment([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'heading_permalink' => [
                'html_class' => 'docs-anchor',
                'id_prefix' => '',
                'fragment_prefix' => '',
                'insert' => 'after',
                'title' => (string) trans('public/chrome.permalink', locale: $locale),
                'symbol' => '#',
                'aria_hidden' => true,
            ],
        ]);

        $environment->addExtension(new CommonMarkCoreExtension);
        $environment->addExtension(new GithubFlavoredMarkdownExtension);
        $environment->addExtension(new HeadingPermalinkExtension);

        return ['parser' => new MarkdownParser($environment), 'renderer' => new HtmlRenderer($environment)];
    }

    private function localizeLinks(Document $document, string $locale): void
    {
        $pages = app(PublicPages::class);

        foreach ($document->iterator() as $node) {
            if (! $node instanceof Link) {
                continue;
            }

            ['url' => $url, 'hreflang' => $hreflang] = $pages->localize($node->getUrl(), $locale);

            $node->setUrl($url);

            if ($hreflang !== null) {
                $node->data->set('attributes/hreflang', $hreflang);
            }
        }
    }

    /**
     * Load images lazily, and reserve their space when we can measure them.
     */
    private function prepareImages(Document $document): void
    {
        foreach ($document->iterator() as $node) {
            if (! $node instanceof Image) {
                continue;
            }

            $node->data->set('attributes/loading', 'lazy');
            $node->data->set('attributes/decoding', 'async');

            $dimensions = $this->dimensions($node->getUrl());

            if ($dimensions !== null) {
                $node->data->set('attributes/width', (string) $dimensions['width']);
                $node->data->set('attributes/height', (string) $dimensions['height']);
            }
        }
    }

    /**
     * The intrinsic size of a root-relative image that is really a file under
     * `public/`. Anything else — remote, missing, outside the directory once
     * `..` and links are resolved, or not a raster image — is left unmeasured.
     *
     * @return array{width: int, height: int}|null
     */
    private function dimensions(string $url): ?array
    {
        if (! str_starts_with($url, '/') || str_starts_with($url, '//')) {
            return null;
        }

        $path = rawurldecode((string) preg_replace('/[?#].*$/s', '', $url));
        $root = realpath(public_path());

        if ($root === false || str_contains($path, "\0")) {
            return null;
        }

        $file = realpath($root.$path);

        if ($file === false || ! str_starts_with($file, $root.DIRECTORY_SEPARATOR) || ! is_file($file)) {
            return null;
        }

        $size = @getimagesize($file);

        return $size === false || $size[0] === 0 || $size[1] === 0
            ? null
            : ['width' => $size[0], 'height' => $size[1]];
    }

    /**
     * Collect the h2/h3 headings, using the anchors the permalink extension
     * already generated so the links can never drift from the ids.
     *
     * @return array<int, array{id: string, title: string, level: int}>
     */
    private function tableOfContents(Document $document): array
    {
        $entries = [];
        $walker = $document->walker();

        while ($event = $walker->next()) {
            $node = $event->getNode();

            if (! $event->isEntering() || ! $node instanceof Heading) {
                continue;
            }

            if (! in_array($node->getLevel(), self::TOC_LEVELS, true)) {
                continue;
            }

            $anchor = $this->anchor($node);
            $title = trim($this->text($node));

            if ($anchor === null || $title === '') {
                continue;
            }

            $entries[] = ['id' => $anchor, 'title' => $title, 'level' => $node->getLevel()];
        }

        return $entries;
    }

    /**
     * The slug the permalink extension attached to a heading, if any.
     */
    private function anchor(Node $heading): ?string
    {
        foreach ($heading->children() as $child) {
            if ($child instanceof HeadingPermalink) {
                return $child->getSlug();
            }
        }

        return null;
    }

    /**
     * The plain text of a heading, ignoring its permalink anchor.
     */
    private function text(Node $node): string
    {
        $text = '';

        foreach ($node->children() as $child) {
            if ($child instanceof HeadingPermalink) {
                continue;
            }

            $text .= $child instanceof StringContainerInterface
                ? $child->getLiteral()
                : $this->text($child);
        }

        return $text;
    }
}
