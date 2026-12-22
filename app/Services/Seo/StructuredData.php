<?php

namespace App\Services\Seo;

use Illuminate\Support\Str;

/**
 * The schema.org nodes the public pages describe themselves with.
 *
 * Every page publishes the same organization and website (from the shared
 * head) and adds nodes of its own that point back at them by `@id`, so a
 * crawler reads one connected graph instead of a new "Bilis" per page. Ids
 * are built on `app.url`, like the canonical link, never on the request host.
 *
 * No ratings, reviews or user counts belong here: we have none to publish.
 */
class StructuredData
{
    /**
     * An absolute URL on the configured origin.
     */
    public static function url(string $path = '/'): string
    {
        $path = trim($path, '/');

        return rtrim((string) config('app.url'), '/').($path === '' ? '' : '/'.$path);
    }

    /**
     * The same page on the configured origin, for a URL that `route()` built
     * on whatever host the request came in on.
     */
    public static function canonical(string $url): string
    {
        return self::url(Str::chopStart($url, [url('/'), self::url()]));
    }

    public static function organizationId(): string
    {
        return self::url().'/#organization';
    }

    public static function websiteId(): string
    {
        return self::url().'/#website';
    }

    public static function softwareId(): string
    {
        return self::url().'/#software';
    }

    /**
     * The nodes every public page carries.
     *
     * The operator's legal name and company id are left out: their defaults
     * name the company behind bilis.app, which a self-hosted instance is not.
     *
     * @return list<array<string, mixed>>
     */
    public static function site(): array
    {
        $name = (string) config('app.name', 'Bilis');

        return [
            array_filter([
                '@type' => 'Organization',
                '@id' => self::organizationId(),
                'name' => $name,
                'url' => self::url(),
                'logo' => self::url('apple-touch-icon.png'),
                'email' => config('legal.contact.general'),
                'sameAs' => config('bilis.github_url') ? [config('bilis.github_url')] : [],
            ]),
            [
                '@type' => 'WebSite',
                '@id' => self::websiteId(),
                'name' => $name,
                'url' => self::url(),
                'publisher' => ['@id' => self::organizationId()],
            ],
        ];
    }

    /**
     * Bilis itself. Free to self-host, and nothing here is purchasable.
     *
     * @return array<string, mixed>
     */
    public static function software(string $description): array
    {
        return [
            '@type' => 'SoftwareApplication',
            '@id' => self::softwareId(),
            'name' => (string) config('app.name', 'Bilis'),
            'description' => $description,
            'url' => self::url(),
            'applicationCategory' => 'DeveloperApplication',
            'operatingSystem' => 'Linux',
            'isAccessibleForFree' => true,
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'],
            'publisher' => ['@id' => self::organizationId()],
        ];
    }

    /**
     * @param  array<int, array{q: string, a: string}>  $entries
     * @return array<string, mixed>
     */
    public static function faq(array $entries): array
    {
        return [
            '@type' => 'FAQPage',
            '@id' => self::url(request()->path()).'#faq',
            'inLanguage' => self::language(),
            'mainEntity' => array_map(fn (array $entry): array => [
                '@type' => 'Question',
                'name' => $entry['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $entry['a']],
            ], array_values($entries)),
        ];
    }

    /**
     * A trail from the site root to the current page, in order.
     *
     * @param  array<int, array{name: string, url: string}>  $trail
     * @return array<string, mixed>
     */
    public static function breadcrumbs(array $trail): array
    {
        $position = 0;

        return [
            '@type' => 'BreadcrumbList',
            '@id' => self::url(request()->path()).'#breadcrumb',
            'itemListElement' => array_map(function (array $crumb) use (&$position): array {
                return [
                    '@type' => 'ListItem',
                    'position' => ++$position,
                    'name' => $crumb['name'],
                    'item' => $crumb['url'],
                ];
            }, array_values($trail)),
        ];
    }

    public static function language(): string
    {
        return str_replace('_', '-', app()->getLocale());
    }
}
