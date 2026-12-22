<?php

namespace App\Http\Middleware;

use App\Http\Controllers\PublicStatusPageController;
use App\Models\StatusPageDomain;
use App\Services\StatusPages\Domains\DomainSettings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Pipeline\Pipeline;
use Symfony\Component\HttpFoundation\Response;

/**
 * Answers a request that arrived on a customer's status page domain.
 *
 * Global and in front of the router, so on such a host there is only the page,
 * its feed and the proof the live check reads: login, the app and the API are
 * not filtered out there, they are never reached.
 */
class ServeStatusPageDomain
{
    /**
     * Set on the request, for {@see SecurityHeaders}.
     */
    public const DOMAIN_ATTRIBUTE = 'status_page_domain';

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $domain = $this->domain($request);

        if ($domain === null) {
            return $next($request);
        }

        $request->attributes->set(self::DOMAIN_ATTRIBUTE, $domain);

        return app(Pipeline::class)
            ->send($request)
            ->through([SecurityHeaders::class])
            ->then(fn (Request $request): Response => $this->respond($request, $domain));
    }

    private function domain(Request $request): ?StatusPageDomain
    {
        $host = strtolower(rtrim($request->getHost(), '.'));

        // No query for our own host, a bare name or an address (healthchecks).
        if (! DomainSettings::enabled()
            || $host === DomainSettings::appHost()
            || ! str_contains($host, '.')
            || filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return null;
        }

        return StatusPageDomain::query()->where('verified_host', $host)->with('page.domain')->first();
    }

    private function respond(Request $request, StatusPageDomain $domain): Response
    {
        $plain = ['Content-Type' => 'text/plain; charset=utf-8'];

        if (! $request->isMethodSafe()) {
            return response('Method not allowed.', 405, [...$plain, 'Allow' => 'GET, HEAD']);
        }

        if ($request->getPathInfo() === StatusPageDomain::PROOF_PATH) {
            return response($domain->recordValue(), 200, $plain);
        }

        $page = $domain->page->isPublic() ? $domain->page : null;
        $controller = app(PublicStatusPageController::class);

        return match (true) {
            $page === null => response('Not found.', 404, $plain),
            $request->getPathInfo() === '/' => response($controller->render($page)),
            $request->getPathInfo() === '/feed.xml' => $controller->renderFeed($page),
            default => response('Not found.', 404, $plain),
        };
    }
}
