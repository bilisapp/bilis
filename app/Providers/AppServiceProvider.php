<?php

namespace App\Providers;

use App\Http\Middleware\AuthenticateProjectApiKey;
use App\Http\Middleware\AuthenticatePublicKey;
use App\Models\AlertRule;
use App\Models\Dashboard;
use App\Models\FixJob;
use App\Models\MetricCard;
use App\Models\NotificationChannel;
use App\Models\Passport\Client;
use App\Models\Project;
use App\Models\ProjectApiKey;
use App\Models\ProjectRepository;
use App\Models\StatusPage;
use App\Models\Team;
use App\Models\UptimeCheck;
use App\Services\Autofix\LocalRunDriver;
use App\Services\Autofix\RunDriver;
use App\Services\Autofix\ScalewayRunDriver;
use App\Services\Ingest\IngestRateUsage;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterval;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as RouteElement;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Passport\Passport;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->configureAutofixRunner();
    }

    /**
     * Bind the driver that starts Ayos runs.
     *
     * The two implementations differ only in how a run is started and stopped —
     * a child process here, a Serverless Job run in production. Everything
     * downstream is the same code on both sides, which is what makes a local
     * end-to-end test worth running.
     *
     * The local driver runs the agent as a child of this process, as the same
     * OS user, next to this app's `.env`. That is fine on a laptop and never
     * what production should do by accident, so production refuses it unless an
     * operator opted in, and a mistyped driver name is an error rather than a
     * silent fall back to it.
     */
    protected function configureAutofixRunner(): void
    {
        $this->app->bind(RunDriver::class, function (): RunDriver {
            $driver = config('autofix.runner.driver');

            return match ($driver) {
                'scaleway' => new ScalewayRunDriver,
                'local' => $this->app->isProduction() && ! config('autofix.runner.allow_local_in_production')
                    ? throw new RuntimeException('The local Autofix runner is disabled in production. Set AUTOFIX_RUNNER_DRIVER=scaleway, or AUTOFIX_RUNNER_ALLOW_LOCAL_IN_PRODUCTION=true to accept running the agent on this host.')
                    : new LocalRunDriver,
                default => throw new RuntimeException(sprintf('Unknown Autofix runner driver "%s".', is_scalar($driver) ? (string) $driver : gettype($driver))),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureRouteBindings();
        $this->configureRateLimiting();
        $this->configurePassport();
    }

    /**
     * Resolve project and API key route parameters within the current team.
     *
     * Slugs are only unique per team, so a project is always looked up through
     * the team in the route; a project from another team resolves to a 404.
     * Fix jobs reach their team the same way, through their project.
     */
    protected function configureRouteBindings(): void
    {
        Route::bind('project', function (string $slug, RouteElement $route): Project {
            $teamSlug = $route->parameter('current_team');

            return Project::query()
                ->where('slug', $slug)
                ->whereHas('team', fn ($query) => $query->where('slug', is_string($teamSlug) ? $teamSlug : null))
                ->firstOrFail();
        });

        Route::bind('fixJob', function (string $uuid, RouteElement $route): FixJob {
            $teamSlug = $route->parameter('current_team');

            return FixJob::query()
                ->where('uuid', $uuid)
                ->whereHas('project.team', fn ($query) => $query->where('slug', is_string($teamSlug) ? $teamSlug : null))
                ->firstOrFail();
        });

        /*
         * Alert rules, dashboards, metric cards and notification channels are ids, resolved through the
         * team in the route — `{current_team}` for the in-app pages, `{team}`
         * on team settings — so another team's id is a 404, never its rule.
         */
        Route::bind('alertRule', function (string $id, RouteElement $route): AlertRule {
            $teamSlug = $route->parameter('current_team');

            abort_unless(ctype_digit($id), 404);

            return AlertRule::query()
                ->whereKey((int) $id)
                ->whereHas('team', fn ($query) => $query->where('slug', is_string($teamSlug) ? $teamSlug : null))
                ->firstOrFail();
        });

        Route::bind('uptimeCheck', function (string $id, RouteElement $route): UptimeCheck {
            $teamSlug = $route->parameter('current_team');

            abort_unless(ctype_digit($id), 404);

            return UptimeCheck::query()
                ->whereKey((int) $id)
                ->whereHas('project.team', fn ($query) => $query->where('slug', is_string($teamSlug) ? $teamSlug : null))
                ->firstOrFail();
        });

        Route::bind('statusPage', function (string $id, RouteElement $route): StatusPage {
            $teamSlug = $route->parameter('current_team');

            abort_unless(ctype_digit($id), 404);

            return StatusPage::query()
                ->whereKey((int) $id)
                ->whereHas('team', fn ($query) => $query->where('slug', is_string($teamSlug) ? $teamSlug : null))
                ->firstOrFail();
        });

        Route::bind('dashboard', function (string $id, RouteElement $route): Dashboard {
            $teamSlug = $route->parameter('current_team');

            abort_unless(ctype_digit($id), 404);

            return Dashboard::query()
                ->whereKey((int) $id)
                ->whereHas('team', fn ($query) => $query->where('slug', is_string($teamSlug) ? $teamSlug : null))
                ->firstOrFail();
        });

        Route::bind('metricCard', function (string $id, RouteElement $route): MetricCard {
            $teamSlug = $route->parameter('current_team');

            abort_unless(ctype_digit($id), 404);

            return MetricCard::query()
                ->whereKey((int) $id)
                ->whereHas('team', fn ($query) => $query->where('slug', is_string($teamSlug) ? $teamSlug : null))
                ->firstOrFail();
        });

        Route::bind('notificationChannel', function (string $id, RouteElement $route): NotificationChannel {
            $team = $route->parameter('team');
            $teamSlug = $team instanceof Team ? $team->slug : $team;

            abort_unless(ctype_digit($id), 404);

            return NotificationChannel::query()
                ->whereKey((int) $id)
                ->whereHas('team', fn ($query) => $query->where('slug', is_string($teamSlug) ? $teamSlug : null))
                ->firstOrFail();
        });

        Route::bind('apiKey', function (string $id, RouteElement $route): ProjectApiKey {
            $project = $route->parameter('project');

            abort_unless($project instanceof Project, 404);

            return $project->apiKeys()->whereKey($id)->firstOrFail();
        });

        /*
         * A project may hold several repositories — one per group of services
         * that share a codebase — so a repository is addressed by id, and
         * resolved through the project so an id from another project (or
         * another team) is a 404 rather than someone else's settings.
         */
        Route::bind('repository', function (string $id, RouteElement $route): ProjectRepository {
            $project = $route->parameter('project');

            abort_unless($project instanceof Project, 404);

            return $project->repositories()->whereKey($id)->firstOrFail();
        });
    }

    /**
     * Rate limit the ingest endpoints, per API key.
     *
     * A rejection is a 429 with `Retry-After`, which every OTLP exporter and
     * the Bilis shipper already treat as retryable — the limiter shapes an
     * abusive or runaway client, it does not blame a well-behaved one. Keys
     * are counted individually so one noisy project cannot starve another.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('ingest', function (Request $request): Limit {
            // A client configured with a DSN sends its public key in a header
            // of its own, so that is read here too: without it every such
            // client would share the one unauthenticated bucket.
            $key = AuthenticateProjectApiKey::keyFromRequest($request)
                ?? AuthenticatePublicKey::keyFromRequest($request);

            // The throttle sorts ahead of the API-key middleware, so the key is
            // read from the request and hashed rather than looked up: a bucket
            // per credential, without a database round trip on every POST.
            // An address that keeps presenting keys that do not exist loses
            // the per-key buckets until it stops: otherwise each invented key
            // would be a fresh full budget.
            if ($key === null || IngestRateUsage::addressIsGuessingKeys($request->ip())) {
                return $this->limit(
                    (int) config('security.ingest_rate_limit_unauthenticated'),
                    IngestRateUsage::bucketForIp($request->ip()),
                );
            }

            return $this->limit(
                (int) config('security.ingest_rate_limit'),
                IngestRateUsage::bucketForKeyHash(ProjectApiKey::hashKey($key)),
            );
        });

        /*
         * The MCP server reads ClickHouse on behalf of a person talking to an
         * assistant, so the ceiling is a person's pace, not an exporter's. It
         * is keyed by user, because one account may have several clients
         * connected at once and they are all the same person.
         */
        RateLimiter::for('mcp', fn (Request $request): Limit => Limit::perMinute(60)
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        // Anonymous OAuth client registration: a person connects an assistant
        // a handful of times, never dozens an hour from one address.
        RateLimiter::for('oauth-register', fn (Request $request): Limit => Limit::perHour(20)
            ->by('oauth-register:'.$request->ip()));
    }

    /**
     * Configure Passport, which exists here only to authenticate the MCP server.
     *
     * Every client is registered dynamically by an AI assistant the first time
     * someone connects, so none of them is first-party and none of them skips
     * the consent screen — `App\Models\Passport\Client` pins that. Access
     * tokens last a day and refresh tokens a month, which is short enough that
     * a forgotten connection expires on its own.
     */
    protected function configurePassport(): void
    {
        Passport::useClientModel(Client::class);

        Passport::authorizationView('mcp.authorize');

        Passport::tokensExpireIn(CarbonInterval::day());
        Passport::refreshTokensExpireIn(CarbonInterval::days(30));
    }

    /**
     * A per-minute limit on the given bucket, or none when it is not positive.
     */
    protected function limit(int $perMinute, string $bucket): Limit
    {
        return $perMinute > 0
            ? Limit::perMinute($perMinute)->by($bucket)
            : Limit::none();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
