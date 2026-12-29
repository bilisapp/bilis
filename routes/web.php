<?php

use App\Http\Controllers\AlertingHealthController;
use App\Http\Controllers\AlertsController;
use App\Http\Controllers\Auth\GitHubLoginController;
use App\Http\Controllers\Autofix\FixJobCancelController;
use App\Http\Controllers\Autofix\FixJobStreamController;
use App\Http\Controllers\Autofix\FixJobStreamTokenController;
use App\Http\Controllers\Autofix\LogFixJobController;
use App\Http\Controllers\AutofixController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocsApiKeyController;
use App\Http\Controllers\DocsController;
use App\Http\Controllers\GlossaryController;
use App\Http\Controllers\InstallScriptController;
use App\Http\Controllers\IssuesController;
use App\Http\Controllers\LogsController;
use App\Http\Controllers\MetricCardsController;
use App\Http\Controllers\MetricDashboardsController;
use App\Http\Controllers\MetricsController;
use App\Http\Controllers\PricingController;
use App\Http\Controllers\ProjectApiKeyController;
use App\Http\Controllers\ProjectBrowserOriginController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectRepositoryController;
use App\Http\Controllers\PublicStatusPageController;
use App\Http\Controllers\Settings\GitHubInstallationController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StatusPageDomainController;
use App\Http\Controllers\StatusPagesController;
use App\Http\Controllers\StatusPageUpdatesController;
use App\Http\Controllers\StyleguideController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Controllers\ToolsController;
use App\Http\Controllers\TracesController;
use App\Http\Controllers\UptimeController;
use App\Http\Controllers\UptimeHealthController;
use App\Http\Controllers\Webhooks\GitHubWebhookController;
use App\Http\Middleware\EnsureTeamMembership;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleFontPreference;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetTeamUrlDefaults;
use App\Services\Localization\PublicPages;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/*
 * The files read by crawlers, feed readers and agents: the same bytes for
 * everyone, so they carry no session or cookies and may be cached by anyone.
 * `SecurityHeaders` stays, which is why the classes are named here instead of
 * dropping the whole `web` group. A page's HTML must never join them: it
 * holds a per-response CSP nonce and a header that depends on who is signed in.
 */
$stateful = [
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    ShareErrorsFromSession::class,
    PreventRequestForgery::class,
    HandleAppearance::class,
    HandleFontPreference::class,
    HandleInertiaRequests::class,
    AddLinkHeadersForPreloadedAssets::class,
    SetTeamUrlDefaults::class,
];

$publicCache = 'cache.headers:public;max_age=3600;etag';

/*
 * The GitHub App's webhook. It lives here rather than in `routes/api.php`
 * because GitHub is configured with one absolute URL per App and the spec
 * pins it at `/webhooks/github`, which the `api` prefix would move. It is
 * unauthenticated apart from `github.signature`, and CSRF-exempt in
 * `bootstrap/app.php` for the same reason.
 */
Route::post('webhooks/github', GitHubWebhookController::class)
    ->middleware('github.signature')
    ->name('webhooks.github');

/*
 * The alerting loop's heartbeat, for an external uptime check. Like `/up` it
 * carries no session, cookies or CSRF: the `web` group is stripped, so a
 * probe every few seconds writes nothing and exposes nothing.
 */
Route::get('health/alerting', AlertingHealthController::class)
    ->withoutMiddleware('web')
    ->name('health.alerting');

/*
 * The same for uptime: the evaluator's heartbeat and whether enough probe
 * regions are reporting for any verdict to be made.
 */
Route::get('health/uptime', UptimeHealthController::class)
    ->withoutMiddleware('web')
    ->name('health.uptime');

/*
 * The public pages that exist in more than one language. Registered once for
 * English at the root and once under every other locale's prefix, where each
 * name gains the locale: `pricing` and `es.pricing`. The prefixes are literal
 * on purpose: `App\Rules\TeamName` reserves a route's first segment only when
 * it is not a parameter. Which page is translated is config/locales.php's
 * answer, and one that is not is a 404. Link to these with `public_route()`.
 */
$localizedPages = function () use ($stateful, $publicCache): void {
    Route::view('/', 'marketing.home')->name('home');
    Route::get('pricing', PricingController::class)->name('pricing');

    /*
     * The blog, rendered from `resources/blog/*.md`. Posts ship with the app.
     */
    Route::get('blog', [BlogController::class, 'index'])->name('blog.index');
    Route::get('blog/feed.xml', [BlogController::class, 'feed'])
        ->withoutMiddleware($stateful)
        ->middleware($publicCache)
        ->name('blog.feed');
    Route::get('blog/{post}', [BlogController::class, 'show'])->name('blog.show');

    /*
     * Free tools for people working with logs and traces. Plain GET forms
     * computed on the server, so each one reads without JavaScript and every
     * result is a link. `tools` is a reserved team name (`App\Rules\TeamName`).
     */
    Route::prefix('tools')->name('tools.')->controller(ToolsController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('log-cost-calculator', 'logCost')->name('log-cost');
        Route::get('log-levels', 'logLevels')->name('log-levels');
        Route::get('traceparent', 'traceparent')->name('traceparent');
        Route::get('timestamp-converter', 'timestamp')->name('timestamp');
        Route::get('crawler-view', 'crawlerView')->name('crawler-view');
        Route::get('uptime-calculator', 'uptime')->name('uptime');
        Route::get('otel-collector-config', 'collectorConfig')->name('collector-config');
        Route::get('percentile-calculator', 'percentile')->name('percentile');
    });

    /*
     * The glossary, rendered from `resources/glossary/*.md`: one term per page.
     * `glossary` is a reserved team name through the route prefix.
     */
    Route::get('glossary', [GlossaryController::class, 'index'])->name('glossary.index');
    Route::get('glossary/{term}', [GlossaryController::class, 'show'])->name('glossary.show');
};

// The locale of every page that is only in English, whatever APP_LOCALE says.
$english = 'public.locale:'.PublicPages::default();

Route::middleware($english)->group($localizedPages);

foreach (PublicPages::prefixed() as $locale) {
    Route::prefix($locale)
        ->name("{$locale}.")
        ->middleware("public.locale:{$locale}")
        ->group($localizedPages);
}

Route::view('terms', 'marketing.terms')->middleware($english)->name('terms');
Route::view('privacy', 'marketing.privacy')->middleware($english)->name('privacy');

/*
 * The form that stands in for a checkout. There is no self-serve billing: the
 * Free plan needs no purchase and anything larger is a conversation, so
 * `contact` is the whole commercial surface. The slug is already a reserved
 * team name (`App\Rules\TeamName`).
 */
Route::get('contact', [ContactController::class, 'show'])->middleware($english)->name('contact.show');
Route::post('contact', [ContactController::class, 'store'])
    ->middleware([$english, 'throttle:5,10'])
    ->name('contact.store');

/*
 * The features: an index, and one page for each. `App\Services\Localization\PublicMenu`
 * is the map every menu, the footer, the sitemap and llms.txt link from, so a
 * page added here is added there too.
 */
Route::view('features', 'marketing.features')->middleware($english)->name('features');

foreach (['logs', 'traces', 'metrics', 'issues', 'alerts', 'uptime', 'status-pages', 'autofix'] as $feature) {
    Route::view("features/{$feature}", "marketing.features.{$feature}")->middleware($english)->name("features.{$feature}");
}

/*
 * The MCP page. It lives under /features because `/mcp` is the server itself —
 * `routes/ai.php` claims that URI, and it is registered before this file.
 */
Route::view('features/mcp', 'marketing.mcp')->middleware($english)->name('features.mcp');

/*
 * Customers' public status pages (specs/status-pages.md). They stand on their
 * own: no session, no cookies, nothing about who is signed in, so the same
 * pages can later be answered on a customer's own domain. `status` is a
 * reserved team name (`App\Rules\TeamName`).
 */
Route::withoutMiddleware($stateful)
    ->controller(PublicStatusPageController::class)
    ->group(function () {
        Route::get('status/{slug}', 'show')->name('status.show');
        Route::get('status/{slug}/feed.xml', 'feed')->name('status.feed');
    });

/*
 * Head-to-head comparisons, one named product per page. `compare` is a
 * reserved team name through the route prefix.
 */
Route::get('compare/datadog', [CompareController::class, 'datadog'])->middleware($english)->name('compare.datadog');

Route::withoutMiddleware($stateful)
    ->middleware([$english, $publicCache])
    ->controller(SitemapController::class)
    ->group(function () {
        Route::get('sitemap.xml', 'sitemap')->name('sitemap');
        Route::get('robots.txt', 'robots')->name('robots');
        Route::get('llms.txt', 'llms')->name('llms');
        // After the fixed names: 404 for anything but the configured key.
        Route::get('{key}.txt', 'indexNowKey')->where('key', '[A-Za-z0-9-]{8,128}')->name('indexnow.key');
    });

Route::get('docs', [DocsController::class, 'index'])->middleware($english)->name('docs.index');

/*
 * The raw markdown of a page, for the "Copy as Markdown" button and for
 * anything reading the docs without a browser. Declared before `docs.show` so
 * the `.md` suffix wins over a page slug ending in those characters.
 */
Route::get('docs/{section}/{page}.md', [DocsController::class, 'markdown'])
    ->where(['section' => '[A-Za-z0-9-]+', 'page' => '[A-Za-z0-9-]+'])
    ->withoutMiddleware($stateful)
    ->middleware([$english, $publicCache])
    ->name('docs.markdown');

Route::get('docs/{section}/{page}', [DocsController::class, 'show'])->middleware($english)->name('docs.show');

/*
 * Issue a project API key from a documentation page, so the placeholders in
 * the code samples can be filled in without leaving the page.
 */
Route::post('docs/api-key', DocsApiKeyController::class)
    ->middleware(['auth', 'verified', 'throttle:10,1'])
    ->name('docs.api-key');

/**
 * Machine-readable pointer to the disclosure policy, per RFC 9116. Rendered
 * rather than served as a static file so Expires can never go stale.
 */
/*
 * The Linux server agent installer (`curl -fsSL <origin>/install.sh | sudo sh`).
 * Public by design: it holds no secret, and the key is passed on the command line.
 */
Route::get('install.sh', InstallScriptController::class)
    ->withoutMiddleware($stateful)
    ->middleware('throttle:60,1')
    ->name('install-script');

Route::get('.well-known/security.txt', function () {
    $lines = [
        'Contact: mailto:'.config('legal.contact.security'),
        'Expires: '.now()->addYear()->startOfDay()->toIso8601ZuluString(),
        'Preferred-Languages: en',
        'Canonical: '.url('/.well-known/security.txt'),
        'Policy: '.config('bilis.github_url').'/blob/main/SECURITY.md',
    ];

    return response(implode(PHP_EOL, $lines).PHP_EOL)
        ->header('Content-Type', 'text/plain; charset=utf-8');
})->name('security-txt');

Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class])
    ->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');
        Route::get('logs', [LogsController::class, 'index'])->name('logs.index');
        Route::get('logs/tail', [LogsController::class, 'tail'])->name('logs.tail');
        Route::get('logs/older', [LogsController::class, 'older'])->name('logs.older');
        Route::get('logs/attributes', [LogsController::class, 'attributes'])->name('logs.attributes');

        /*
         * Traces. The `{trace}` segment is a 32-character hex id, pinned so the
         * list route can never be shadowed by a trace whose id happens to spell
         * a word, and so a malformed id is a 404 rather than a query.
         */
        Route::get('traces', [TracesController::class, 'index'])->name('traces.index');

        /*
         * The traces surface's second tab, and the list's live poll. Both sit
         * before the `{trace}` route for readability only — a 32-character hex
         * constraint cannot match either word.
         */
        Route::get('traces/latency', [TracesController::class, 'latency'])->name('traces.latency');
        Route::get('traces/tail', [TracesController::class, 'tail'])->name('traces.tail');

        /*
         * The log viewer's trace preview, over XHR. It sits before the page
         * route only for readability — the two cannot collide, one is a single
         * segment and the other two.
         */
        Route::get('traces/{trace}/panel', [TracesController::class, 'panel'])
            ->where('trace', '[0-9a-fA-F]{32}')
            ->name('traces.panel');

        Route::get('traces/{trace}', [TracesController::class, 'show'])
            ->where('trace', '[0-9a-fA-F]{32}')
            ->name('traces.show');

        /*
         * Issues. `{fingerprint}` is the sha256 ErrorFingerprinter writes,
         * pinned so a malformed one is a 404 rather than a query; the project
         * is the team-scoped binding, because a fingerprint is only unique
         * within one.
         */
        Route::get('issues', [IssuesController::class, 'index'])->name('issues.index');
        Route::get('issues/{project}/{fingerprint}', [IssuesController::class, 'show'])
            ->where('fingerprint', '[0-9a-f]{64}')
            ->name('issues.show');
        Route::patch('issues/{project}/{fingerprint}', [IssuesController::class, 'update'])
            ->where('fingerprint', '[0-9a-f]{64}')
            ->name('issues.update');

        /*
         * Alerts. `{alertRule}` is an id bound through the team in
         * `AppServiceProvider`, so another team's rule is a 404. `preview` and
         * `history` sit before it for readability only — the binding refuses
         * anything that is not digits.
         */
        Route::get('alerts', [AlertsController::class, 'index'])->name('alerts.index');
        Route::get('alerts/history', [AlertsController::class, 'history'])->name('alerts.history');
        Route::get('alerts/templates', [AlertsController::class, 'templates'])->name('alerts.templates.index');
        Route::post('alerts/templates/{template}', [AlertsController::class, 'activateTemplate'])
            ->where('template', '[a-z0-9_.]+')
            ->name('alerts.templates.activate');
        Route::get('alerts/create', [AlertsController::class, 'create'])->name('alerts.create');
        Route::post('alerts', [AlertsController::class, 'store'])->name('alerts.store');
        Route::post('alerts/preview', [AlertsController::class, 'preview'])
            ->middleware('throttle:30,1')
            ->name('alerts.preview');
        Route::get('alerts/{alertRule}', [AlertsController::class, 'show'])->name('alerts.show');
        Route::get('alerts/{alertRule}/edit', [AlertsController::class, 'edit'])->name('alerts.edit');
        Route::put('alerts/{alertRule}', [AlertsController::class, 'update'])->name('alerts.update');
        Route::delete('alerts/{alertRule}', [AlertsController::class, 'destroy'])->name('alerts.destroy');
        Route::post('alerts/{alertRule}/mute', [AlertsController::class, 'mute'])->name('alerts.mute');
        Route::post('alerts/{alertRule}/toggle', [AlertsController::class, 'toggle'])->name('alerts.toggle');

        /*
         * Uptime checks (specs/uptime.md). `{uptimeCheck}` is an id bound
         * through its project's team in `AppServiceProvider`, so another
         * team's check is a 404. `uptime/create` must stay above
         * `uptime/{uptimeCheck}`, which would otherwise match it and 404.
         */
        Route::get('uptime', [UptimeController::class, 'index'])->name('uptime.index');
        Route::get('uptime/create', [UptimeController::class, 'create'])->name('uptime.create');
        Route::post('uptime', [UptimeController::class, 'store'])->name('uptime.store');
        Route::get('uptime/{uptimeCheck}', [UptimeController::class, 'show'])->name('uptime.show');
        Route::get('uptime/{uptimeCheck}/edit', [UptimeController::class, 'edit'])->name('uptime.edit');
        Route::put('uptime/{uptimeCheck}', [UptimeController::class, 'update'])->name('uptime.update');
        Route::delete('uptime/{uptimeCheck}', [UptimeController::class, 'destroy'])->name('uptime.destroy');
        Route::post('uptime/{uptimeCheck}/toggle', [UptimeController::class, 'toggle'])->name('uptime.toggle');
        Route::post('uptime/{uptimeCheck}/mute', [UptimeController::class, 'mute'])->name('uptime.mute');

        /*
         * Public status pages, managed (specs/status-pages.md). `{statusPage}`
         * is an id bound through the team; `preview` is the public page as its
         * team sees it before publishing.
         */
        Route::get('status-pages', [StatusPagesController::class, 'index'])->name('status-pages.index');
        Route::get('status-pages/create', [StatusPagesController::class, 'create'])->name('status-pages.create');
        Route::post('status-pages', [StatusPagesController::class, 'store'])->name('status-pages.store');
        Route::get('status-pages/{statusPage}/edit', [StatusPagesController::class, 'edit'])->name('status-pages.edit');
        Route::get('status-pages/{statusPage}/preview', [StatusPagesController::class, 'preview'])->name('status-pages.preview');
        Route::put('status-pages/{statusPage}', [StatusPagesController::class, 'update'])->name('status-pages.update');
        Route::delete('status-pages/{statusPage}', [StatusPagesController::class, 'destroy'])->name('status-pages.destroy');
        Route::put('status-pages/{statusPage}/domain', [StatusPageDomainController::class, 'store'])->name('status-pages.domain.store');
        Route::post('status-pages/{statusPage}/domain/check', [StatusPageDomainController::class, 'check'])
            ->middleware('throttle:10,1')
            ->name('status-pages.domain.check');
        Route::delete('status-pages/{statusPage}/domain', [StatusPageDomainController::class, 'destroy'])->name('status-pages.domain.destroy');
        Route::post('status-pages/{statusPage}/updates', [StatusPageUpdatesController::class, 'store'])->name('status-pages.updates.store');
        Route::delete('status-pages/{statusPage}/updates/{update}', [StatusPageUpdatesController::class, 'destroy'])
            ->whereNumber('update')
            ->name('status-pages.updates.destroy');

        Route::get('metrics', [MetricsController::class, 'index'])->name('metrics.index');
        Route::get('metrics/hosts', [MetricsController::class, 'hosts'])->name('metrics.hosts');

        /*
         * Metric dashboards. `{dashboard}` and `{metricCard}` are ids bound
         * through the team in `AppServiceProvider`. The pair route is the
         * mapping itself: PUT puts a card on a dashboard, DELETE takes it off,
         * and repeating either changes nothing.
         */
        Route::get('metrics/dashboards', [MetricDashboardsController::class, 'index'])->name('metrics.dashboards.index');
        Route::post('metrics/dashboards', [MetricDashboardsController::class, 'store'])->name('metrics.dashboards.store');
        Route::get('metrics/dashboards/{dashboard}', [MetricDashboardsController::class, 'show'])->name('metrics.dashboards.show');
        Route::patch('metrics/dashboards/{dashboard}', [MetricDashboardsController::class, 'update'])->name('metrics.dashboards.update');
        Route::delete('metrics/dashboards/{dashboard}', [MetricDashboardsController::class, 'destroy'])->name('metrics.dashboards.destroy');
        Route::put('metrics/dashboards/{dashboard}/cards', [MetricDashboardsController::class, 'reorderCards'])->name('metrics.dashboards.cards.reorder');
        Route::put('metrics/dashboards/{dashboard}/cards/{metricCard}', [MetricDashboardsController::class, 'putCard'])->name('metrics.dashboards.cards.put');
        Route::delete('metrics/dashboards/{dashboard}/cards/{metricCard}', [MetricDashboardsController::class, 'removeCard'])->name('metrics.dashboards.cards.remove');
        Route::post('metrics/cards', [MetricCardsController::class, 'store'])->name('metrics.cards.store');
        Route::put('metrics/cards/{metricCard}', [MetricCardsController::class, 'update'])->name('metrics.cards.update');
        Route::delete('metrics/cards/{metricCard}', [MetricCardsController::class, 'destroy'])->name('metrics.cards.destroy');

        Route::get('projects', [ProjectController::class, 'index'])->name('projects.index');
        Route::post('projects', [ProjectController::class, 'store'])->name('projects.store');
        Route::get('projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
        Route::patch('projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
        Route::delete('projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');

        Route::patch('projects/{project}/browser-origins', [ProjectBrowserOriginController::class, 'update'])->name('projects.browser-origins.update');

        Route::post('projects/{project}/api-keys', [ProjectApiKeyController::class, 'store'])->name('projects.api-keys.store');
        Route::delete('projects/{project}/api-keys/{apiKey}', [ProjectApiKeyController::class, 'destroy'])->name('projects.api-keys.destroy');

        /*
         * The repository one project's autofix attempts may touch. `available`
         * is a live GitHub call answered as JSON, so a slow or broken GitHub
         * degrades the picker instead of the settings page around it.
         */
        Route::get('projects/{project}/repository/available', [ProjectRepositoryController::class, 'available'])->name('projects.repository.available');
        Route::post('projects/{project}/repository', [ProjectRepositoryController::class, 'store'])->name('projects.repository.store');
        Route::patch('projects/{project}/repositories/{repository}', [ProjectRepositoryController::class, 'update'])->name('projects.repository.update');
        Route::delete('projects/{project}/repositories/{repository}', [ProjectRepositoryController::class, 'destroy'])->name('projects.repository.destroy');

        /*
         * Autofix. `{fixJob}` is bound through its project's team in
         * `AppServiceProvider`, so a job from another team is a 404 before any
         * policy runs; `FixJobPolicy` then answers the same question from the
         * model rather than from the URL.
         */
        Route::get('autofix', [AutofixController::class, 'index'])->name('autofix.index');

        /*
         * A job spawned by a person rather than by the scan. It sits above the
         * `{fixJob}` routes because `jobs` would otherwise be read as a uuid,
         * and it is throttled: an agent run is expensive, and the budgets that
         * bound it are per repository rather than per person.
         */
        Route::post('autofix/jobs', [AutofixController::class, 'store'])
            ->middleware('throttle:20,1')
            ->name('autofix.store');

        /*
         * A job raised from one log line in the viewer. Sits alongside
         * `jobs` and above `{fixJob}` for the same reason, and carries the
         * same throttle: it spends an agent run, and the repository is
         * derived from the line's service rather than named by the browser.
         */
        Route::post('autofix/from-log', LogFixJobController::class)
            ->middleware('throttle:20,1')
            ->name('autofix.from-log');

        Route::get('autofix/{fixJob}', [AutofixController::class, 'show'])->name('autofix.show');
        Route::post('autofix/{fixJob}/stream-token', FixJobStreamTokenController::class)
            ->middleware('throttle:30,1')
            ->name('autofix.stream-token');
        Route::post('autofix/{fixJob}/cancel', FixJobCancelController::class)->name('autofix.cancel');

        /*
         * The live transcript. This used to be an Ayos endpoint the browser
         * reached across an origin; a container run has nothing listening, so
         * the run POSTs its events to Bilis and this streams them back out of
         * the row we already persist them in.
         */
        Route::get('autofix/{fixJob}/stream', FixJobStreamController::class)->name('autofix.stream');

        /*
         * Start of the GitHub App install round trip. The other half — the
         * App's Setup URL — cannot live under the team prefix, because GitHub
         * holds exactly one absolute URL for the whole App.
         */
        Route::get('settings/github/connect', [GitHubInstallationController::class, 'connect'])->name('github.installations.connect');
    });

/*
 * The GitHub App's Setup URL. GitHub sends every team here with no team in the
 * path, so the team is carried in the signed `state` blob the connect route
 * minted — see `App\Services\Autofix\GitHubInstallState`.
 */
Route::get('settings/github/setup', [GitHubInstallationController::class, 'setup'])
    ->middleware(['auth', 'verified'])
    ->name('github.installations.setup');

/*
 * "Continue with GitHub". The callback links the GitHub identity to an
 * existing account by its verified primary email, or registers a new one with
 * its personal team, and is the only place `github_id` is ever written.
 */
Route::middleware('guest')->group(function () {
    Route::get('auth/github/redirect', [GitHubLoginController::class, 'redirect'])->name('github.redirect');
    Route::get('auth/github/callback', [GitHubLoginController::class, 'callback'])->name('github.callback');
});

/*
 * The styleguide is the one public Inertia surface.
 *
 * It is a live gallery of the application's own Vue components, so it cannot
 * be Blade like the rest of the public pages — rendering the components is
 * the whole point. It therefore boots the app bundle for a logged-out
 * visitor and paints after JavaScript, which is acceptable for a component
 * reference and is not a licence for any other public page to do the same.
 */
Route::get('styleguide', StyleguideController::class)->middleware($english)->name('styleguide');

Route::middleware(['auth'])->group(function () {
    Route::post('invitations/{invitation}/accept', [TeamInvitationController::class, 'accept'])->name('invitations.accept');
    Route::delete('invitations/{invitation}', [TeamInvitationController::class, 'decline'])->name('invitations.decline');
});

require __DIR__.'/settings.php';
