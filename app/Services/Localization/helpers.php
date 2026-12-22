<?php

/*
 * Loaded from bootstrap/app.php. Views of public pages link with these instead
 * of route(), so a localized page never sends a reader to English by accident.
 */

use App\Services\Localization\PublicPages;
use Illuminate\Support\HtmlString;

if (! function_exists('public_route')) {
    /**
     * A public page's URL in the current locale, or in English when it has no
     * translation. `$page` is the English route name.
     *
     * @param  array<string, mixed>  $params
     */
    function public_route(string $page, array $params = [], ?string $locale = null): string
    {
        return app(PublicPages::class)->url($page, $params, $locale);
    }
}

if (! function_exists('public_href')) {
    /**
     * The `href` attribute of a link to a public page, with the `hreflang` an
     * English target needs on a localized page: `<a {{ public_href('docs.index') }}>`.
     *
     * @param  array<string, mixed>  $params
     */
    function public_href(string $page, array $params = [], string $fragment = ''): HtmlString
    {
        $pages = app(PublicPages::class);
        $language = $pages->fallbackLanguage($page, $params);

        return new HtmlString(
            'href="'.e($pages->url($page, $params).$fragment).'"'.($language === null ? '' : ' hreflang="'.$language.'"'),
        );
    }
}

if (! function_exists('public_html')) {
    /**
     * Our own HTML from a language file, with its links pointed at the current
     * locale. Never for anything a visitor typed.
     */
    function public_html(string $html): HtmlString
    {
        return new HtmlString(app(PublicPages::class)->localizeHtml($html));
    }
}
