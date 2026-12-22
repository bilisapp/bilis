<?php

namespace App\Services\Localization;

use App\Services\Blog\BlogRepository;
use App\Services\Glossary\GlossaryRepository;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Which public page exists in which language, and at what address.
 *
 * The one authority behind the language switcher, hreflang, the sitemap and
 * every link on a localized page. A page is named by its English route name
 * ("tools.uptime") plus its route parameters. The static ones are listed in
 * `config/locales.php`; a post or a term exists where its file does. A link to
 * a page that has no translation goes to the English one.
 */
class PublicPages
{
    /**
     * @return list<string>
     */
    public static function supported(): array
    {
        return array_keys((array) config('locales.supported'));
    }

    public static function default(): string
    {
        return (string) config('locales.default');
    }

    /**
     * The locales with an address prefix of their own.
     *
     * @return list<string>
     */
    public static function prefixed(): array
    {
        return array_values(array_diff(self::supported(), [self::default()]));
    }

    /**
     * The name a page's route is registered under in one locale.
     */
    public static function routeName(string $page, string $locale): string
    {
        return $locale === self::default() ? $page : "{$locale}.{$page}";
    }

    /**
     * The locales a page exists in, English included.
     *
     * @param  array<string, mixed>  $params
     * @return list<string>
     */
    public function locales(string $page, array $params = []): array
    {
        return array_values(array_filter(
            self::supported(),
            fn (string $locale): bool => $this->exists($page, $params, $locale),
        ));
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function exists(string $page, array $params, string $locale): bool
    {
        // Read as a map, because a route name holds the dots config() would split on.
        if ($locale !== self::default() && ! in_array($locale, config('locales.pages')[$page] ?? [], true)) {
            return false;
        }

        /*
         * Resolved here rather than injected: the repositories render
         * markdown, and the renderer asks this class where its links go.
         */
        return match ($page) {
            'blog.show' => app(BlogRepository::class)->find((string) ($params['post'] ?? ''), $locale) !== null,
            'glossary.show' => app(GlossaryRepository::class)->find((string) ($params['term'] ?? ''), $locale) !== null,
            'blog.index', 'blog.feed' => $locale === self::default() || app(BlogRepository::class)->posts($locale) !== [],
            'glossary.index' => $locale === self::default() || app(GlossaryRepository::class)->entries($locale) !== [],
            default => true,
        };
    }

    /**
     * The absolute URL of a page in a locale, or in English when it has no
     * translation. Parameters the route does not name become the query string.
     *
     * @param  array<string, mixed>  $params
     */
    public function url(string $page, array $params = [], ?string $locale = null): string
    {
        return route(self::routeName($page, $this->served($page, $params, $locale)), $params);
    }

    /**
     * The hreflang of a link that leaves the current language because its page
     * is only in English, or null.
     *
     * @param  array<string, mixed>  $params
     */
    public function fallbackLanguage(string $page, array $params = [], ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();

        return $this->served($page, $params, $locale) === $locale || ! in_array($locale, self::supported(), true)
            ? null
            : self::hreflang(self::default());
    }

    /**
     * Every language version of a page by hreflang, itself included, plus
     * `x-default`. Empty when the page is only in English.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, string>
     */
    public function alternates(string $page, array $params = []): array
    {
        $locales = $this->locales($page, $params);

        if (count($locales) < 2) {
            return [];
        }

        $alternates = [];

        foreach ($locales as $locale) {
            $alternates[self::hreflang($locale)] = route(self::routeName($page, $locale), $params);
        }

        return [...$alternates, 'x-default' => route($page, $params)];
    }

    /**
     * The page being served, or null outside a named route.
     *
     * @return array{page: string, params: array<string, mixed>}|null
     */
    public function current(): ?array
    {
        $route = request()->route();
        $name = $route?->getName();

        if ($route === null || $name === null) {
            return null;
        }

        [$prefix, $rest] = [Str::before($name, '.'), Str::after($name, '.')];

        return [
            'page' => in_array($prefix, self::prefixed(), true) ? $rest : $name,
            // Named in the URI only: Route::view() adds its own defaults to the rest.
            'params' => array_intersect_key($route->parameters(), array_flip($route->parameterNames())),
        ];
    }

    /**
     * Point an English URL written in translated content at the same page in
     * the content's language. Another site's URL, and an address in the page
     * itself, come back unchanged.
     *
     * @return array{url: string, hreflang: string|null} hreflang is set when the target is English
     */
    public function localize(string $url, string $locale): array
    {
        if ($locale === self::default() || ! in_array($locale, self::supported(), true)) {
            return ['url' => $url, 'hreflang' => null];
        }

        $origin = '';

        foreach (array_unique([url('/'), rtrim((string) config('app.url'), '/')]) as $candidate) {
            if ($candidate !== '' && ($url === $candidate || Str::startsWith($url, [$candidate.'/', $candidate.'?', $candidate.'#']))) {
                $origin = $candidate;
            }
        }

        $relative = substr($url, strlen($origin));

        if ($origin === '' && (! str_starts_with($relative, '/') || str_starts_with($relative, '//'))) {
            return ['url' => $url, 'hreflang' => null];
        }

        $path = (string) preg_replace('/[?#].*$/s', '', $relative);

        if (in_array(explode('/', trim($path, '/'))[0], self::prefixed(), true)) {
            return ['url' => $url, 'hreflang' => null];
        }

        $target = $this->match($path);

        if ($target === null || ! $this->exists($target['page'], $target['params'], $locale)) {
            return ['url' => $url, 'hreflang' => self::hreflang(self::default())];
        }

        return [
            'url' => $origin.route(self::routeName($target['page'], $locale), $target['params'], false).substr($relative, strlen($path)),
            'hreflang' => null,
        ];
    }

    /**
     * {@see localize()} for every link in a piece of our own HTML.
     */
    public function localizeHtml(string $html, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        if ($locale === self::default() || ! str_contains($html, '<a ')) {
            return $html;
        }

        return (string) preg_replace_callback(
            '/(<a\b[^>]*?\bhref=")([^"]*)"(?![^>]*\bhreflang=)/i',
            function (array $matches) use ($locale): string {
                ['url' => $url, 'hreflang' => $hreflang] = $this->localize(html_entity_decode($matches[2]), $locale);

                return $matches[1].e($url).'"'.($hreflang === null ? '' : ' hreflang="'.$hreflang.'"');
            },
            $html,
        );
    }

    /**
     * Changes whenever a page gains or loses a translation in this locale, for
     * the cache keys of HTML whose links were localized.
     */
    public function fingerprint(string $locale): string
    {
        if ($locale === self::default()) {
            return $locale;
        }

        return $locale.':'.md5((string) json_encode([
            config('locales.pages'),
            array_column(app(BlogRepository::class)->posts($locale), 'slug'),
            array_column(app(GlossaryRepository::class)->entries($locale), 'slug'),
        ]));
    }

    public static function hreflang(string $locale): string
    {
        return (string) config("locales.supported.{$locale}.hreflang", $locale);
    }

    /**
     * The locale a link to this page ends up in.
     *
     * @param  array<string, mixed>  $params
     */
    private function served(string $page, array $params, ?string $locale): string
    {
        $locale ??= app()->getLocale();

        return $locale !== self::default() && in_array($locale, self::supported(), true) && $this->exists($page, $params, $locale)
            ? $locale
            : self::default();
    }

    /**
     * The translatable page an English path belongs to. Compared with the
     * route patterns by hand, because asking the router to match would rebind
     * the parameters of the route being served.
     *
     * @return array{page: string, params: array<string, string>}|null
     */
    private function match(string $path): ?array
    {
        $path = trim($path, '/');

        foreach (array_keys((array) config('locales.pages')) as $page) {
            $uri = trim((string) Route::getRoutes()->getByName((string) $page)?->uri(), '/');
            $pattern = preg_replace('/\\\\\{(\w+)\\\\\}/', '(?<$1>[^/]+)', preg_quote($uri, '#'));

            if (preg_match("#^{$pattern}$#", $path, $matches) === 1) {
                return [
                    'page' => (string) $page,
                    'params' => array_filter($matches, is_string(...), ARRAY_FILTER_USE_KEY),
                ];
            }
        }

        return null;
    }
}
