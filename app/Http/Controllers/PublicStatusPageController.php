<?php

namespace App\Http\Controllers;

use App\Http\Middleware\ServeStatusPageDomain;
use App\Models\StatusPage;
use App\Services\StatusPages\StatusPageReport;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

/**
 * A customer's status page, for anyone (specs/status-pages.md). A page that is
 * not published answers exactly like one that does not exist.
 */
class PublicStatusPageController extends Controller
{
    public function __construct(private readonly StatusPageReport $report) {}

    /**
     * The page at its Bilis address, which sends visitors on to the page's own
     * domain while that works. Never a permanent redirect: browsers would keep
     * following it after the domain is gone.
     */
    public function show(string $slug): View|RedirectResponse
    {
        $page = $this->page($slug);

        return $page->usesDomain() ? redirect()->away($page->publicUrl()) : $this->render($page);
    }

    /**
     * The page's outages as Atom, for people who want to be told.
     */
    public function feed(string $slug): Response|RedirectResponse
    {
        $page = $this->page($slug);

        return $page->usesDomain() ? redirect()->away($page->publicUrl('feed.xml')) : $this->renderFeed($page);
    }

    /**
     * Also what {@see ServeStatusPageDomain} answers on the page's own domain.
     */
    public function render(StatusPage $page): View
    {
        return view('status.show', ['page' => $page, 'report' => $this->report->cached($page), 'preview' => false]);
    }

    public function renderFeed(StatusPage $page): Response
    {
        return response()
            ->view('status.feed', ['page' => $page, 'report' => $this->report->cached($page)])
            ->header('Content-Type', 'application/atom+xml; charset=utf-8');
    }

    /**
     * The page at a Bilis address. {@see ServeStatusPageDomain} finds the one
     * on a custom domain.
     */
    private function page(string $slug): StatusPage
    {
        return StatusPage::query()
            ->where('slug', $slug)
            ->where('published', true)
            ->with('domain')
            ->whereHas('team')
            ->firstOrFail();
    }
}
