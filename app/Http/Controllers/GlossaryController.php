<?php

namespace App\Http\Controllers;

use App\Services\Docs\DocsRepository;
use App\Services\Glossary\GlossaryEntry;
use App\Services\Glossary\GlossaryRepository;
use App\Services\Localization\PublicPages;
use App\Services\Seo\StructuredData;
use App\Services\Tools\ToolCatalog;
use Illuminate\View\View;

/**
 * The public glossary, rendered from `resources/glossary/*.md`, in the language
 * of the route (`SetPublicLocale`).
 */
class GlossaryController extends Controller
{
    public function __construct(
        private readonly GlossaryRepository $glossary,
        private readonly DocsRepository $docs,
        private readonly PublicPages $pages,
    ) {}

    /**
     * Every term with its short description.
     */
    public function index(): View
    {
        $entries = $this->glossary->entries(app()->getLocale());

        return view('glossary.index', [
            'entries' => $entries,
            'nodes' => [
                [
                    '@type' => 'DefinedTermSet',
                    '@id' => $this->termSetId(),
                    'name' => __('public/glossary.set_name'),
                    'description' => __('public/glossary.index_intro'),
                    'url' => StructuredData::canonical(public_route('glossary.index')),
                    'inLanguage' => StructuredData::language(),
                    'publisher' => ['@id' => StructuredData::organizationId()],
                    'hasDefinedTerm' => array_map(fn (GlossaryEntry $entry): array => [
                        '@type' => 'DefinedTerm',
                        '@id' => $this->termId($entry),
                        'name' => $entry->term,
                        'url' => StructuredData::canonical($entry->url()),
                    ], $entries),
                ],
                StructuredData::breadcrumbs([
                    ['name' => __('public/glossary.home'), 'url' => StructuredData::canonical(public_route('home'))],
                    ['name' => __('public/glossary.name'), 'url' => StructuredData::canonical(public_route('glossary.index'))],
                ]),
            ],
        ]);
    }

    /**
     * One term.
     */
    public function show(string $term): View
    {
        $entry = $this->glossary->find($term, app()->getLocale());

        abort_if($entry === null, 404);

        return view('glossary.show', [
            'entry' => $entry,
            'rendered' => $this->glossary->render($entry),
            'related' => $this->glossary->related($entry),
            'resources' => $this->resources($entry),
            'nodes' => [
                [
                    '@type' => 'DefinedTerm',
                    '@id' => $this->termId($entry),
                    'name' => $entry->term,
                    'description' => $entry->answer,
                    'url' => StructuredData::canonical($entry->url()),
                    'inDefinedTermSet' => ['@id' => $this->termSetId()],
                    'inLanguage' => StructuredData::language(),
                ],
                StructuredData::breadcrumbs([
                    ['name' => __('public/glossary.home'), 'url' => StructuredData::canonical(public_route('home'))],
                    ['name' => __('public/glossary.name'), 'url' => StructuredData::canonical(public_route('glossary.index'))],
                    ['name' => $entry->term, 'url' => StructuredData::canonical($entry->url())],
                ]),
            ],
        ]);
    }

    /**
     * The tools and docs pages an entry points at, named by the catalogue
     * that owns them so a renamed page is renamed here too. A path neither
     * catalogue knows is left out.
     *
     * @return list<array{kind: 'tool'|'doc', name: string, url: string, hreflang: string|null}>
     */
    private function resources(GlossaryEntry $entry): array
    {
        $tools = [];

        foreach (ToolCatalog::all() as $tool) {
            $tools[route($tool['route'], absolute: false)] = $tool;
        }

        $resources = [];

        foreach ($entry->resources as $path) {
            if (isset($tools[$path])) {
                $resources[] = [
                    'kind' => 'tool',
                    'name' => $tools[$path]['name'],
                    'url' => public_route($tools[$path]['route']),
                    'hreflang' => $this->pages->fallbackLanguage($tools[$path]['route']),
                ];

                continue;
            }

            $segments = explode('/', trim($path, '/'));
            $page = count($segments) === 3 && $segments[0] === 'docs'
                ? $this->docs->find($segments[1], $segments[2])
                : null;

            if ($page !== null) {
                $resources[] = [
                    'kind' => 'doc',
                    'name' => $page->title,
                    'url' => $page->url(),
                    'hreflang' => $this->pages->fallbackLanguage('docs.show'),
                ];
            }
        }

        return $resources;
    }

    private function termSetId(): string
    {
        return StructuredData::canonical(public_route('glossary.index')).'#terms';
    }

    private function termId(GlossaryEntry $entry): string
    {
        return StructuredData::canonical($entry->url()).'#term';
    }
}
