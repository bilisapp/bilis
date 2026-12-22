<?php

namespace App\Http\Middleware;

use App\Services\Localization\PublicPages;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serve a public page in the language its address names.
 *
 * The route says which: `public.locale:es`. Nothing about the visitor is read
 * — no Accept-Language, cookie, session or address — so one URL is one page
 * for everyone and nobody is redirected. English routes name it too, or an
 * instance with another APP_LOCALE would label English text as that language.
 *
 * A page with no translation is a 404 here, never English under a prefix. The
 * previous locale comes back afterwards, because an Octane worker lives on.
 */
class SetPublicLocale
{
    public function __construct(private readonly PublicPages $pages) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $locale): Response
    {
        $previous = app()->getLocale();

        app()->setLocale($locale);

        try {
            $current = $this->pages->current();

            if ($locale !== PublicPages::default() && $current !== null) {
                abort_unless($this->pages->exists($current['page'], $current['params'], $locale), 404);
            }

            return $next($request);
        } finally {
            app()->setLocale($previous);
        }
    }
}
