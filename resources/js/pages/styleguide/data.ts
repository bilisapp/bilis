import type {
    AlertEventSummary,
    AlertExample,
    AlertInstanceSummary,
    AlertPreviewResult,
    AlertRuleSummary,
    AlertTemplateSummary,
    NeedsAttentionList,
    Breadcrumb,
    FixJobEvent,
    FixJobStatus,
    HostList,
    IngestRateUsage,
    IssueDetail,
    IssueEvent,
    IssueEventList,
    IssueHistograms,
    IssueListItem,
    IssueTagResult,
    LogAutofixState,
    LogEntry,
    LogHistogram,
    MetricAttributes,
    MetricCatalog,
    MetricSeries,
    MetricSeriesResult,
    NotificationChannelSummary,
    PlanUsage,
    ProjectRepository,
    ServiceLatencyResult,
    SeverityLevel,
    Span,
    StackFrame,
    StatusPageDomainSettings,
    TeamLlmCredential,
    TraceHistogram,
    TracePanelResult,
    TraceSummary,
    UptimeAgentCheck,
    UptimeCheckRow,
    UptimeDailyBar,
    UptimeIncident,
    UptimeResponseTimes,
} from '@/types';

export type Swatch = {
    /** Human readable name of the colour or token. */
    name: string;
    /** Utility classes applied to the preview block. */
    className: string;
    /** The utility a developer would reach for, shown as a label. */
    label: string;
    /** Source hex, only known for the static brand palette. */
    hex?: string;
    /** Where the colour is meant to be used. */
    note?: string;
    /** Text rendered inside the preview block. */
    preview?: string;
};

/**
 * The neutral ladder every surface is cut from.
 *
 * Bilis spends colour on data and nowhere else, so the interface is built
 * entirely from these achromatic steps. They all carry the same faint
 * cool cast, which is what keeps them reading as one material instead of a
 * pile of unrelated greys — and what leaves severity as the only hue on
 * screen. Rendered through their utilities, so they invert with the mode.
 */
export const SURFACE_SWATCHES: Swatch[] = [
    {
        name: 'Sidebar',
        className: 'bg-sidebar text-sidebar-foreground',
        label: 'bg-sidebar',
        preview: 'Aa',
        note: 'The rail. One step below the page in both modes, so navigation separates from work without needing a colour.',
    },
    {
        name: 'Background',
        className: 'bg-background text-foreground',
        label: 'bg-background',
        preview: 'Aa',
        note: 'The page the content panel sits on.',
    },
    {
        name: 'Card',
        className: 'bg-card text-card-foreground',
        label: 'bg-card',
        preview: 'Aa',
        note: 'Every panel that should read as a surface: the toolbar, the volume strip, the log list.',
    },
    {
        name: 'Muted',
        className: 'bg-muted text-muted-foreground',
        label: 'bg-muted',
        preview: 'Aa',
        note: 'Expanded log detail and other quiet fills inside a card.',
    },
    {
        name: 'Accent',
        className: 'bg-accent text-accent-foreground',
        label: 'bg-accent',
        preview: 'Aa',
        note: 'The pointer response: row hover, menu highlight, ghost button fill.',
    },
    {
        name: 'Secondary',
        className: 'bg-secondary text-secondary-foreground',
        label: 'bg-secondary',
        preview: 'Aa',
        note: 'Selected chips and quiet buttons.',
    },
    {
        name: 'Border',
        className: 'bg-border text-foreground',
        label: 'bg-border',
        preview: 'Aa',
        note: 'Every hairline. Always 1px — emphasis comes from fill or tone, never from a heavier stroke.',
    },
    {
        name: 'Input',
        className: 'bg-input text-foreground',
        label: 'bg-input',
        preview: 'Aa',
        note: 'Field outlines, one step darker than a plain border so a transparent input still reads as an input.',
    },
    {
        name: 'Foreground',
        className: 'bg-foreground text-background',
        label: 'bg-foreground',
        preview: 'Aa',
        note: 'Ink — and the primary action, which is filled with ink rather than with an accent colour.',
    },
];

/**
 * Semantic shadcn tokens. Rendered through their utilities so that they
 * invert with the active colour scheme.
 */
export const TOKEN_SWATCHES: Swatch[] = [
    {
        name: 'Background / Foreground',
        className: 'bg-background text-foreground',
        label: 'bg-background text-foreground',
        preview: 'Aa',
        note: 'The page and the ink on it. Near-white on charcoal in light, charcoal on near-white in dark.',
    },
    {
        name: 'Card',
        className: 'bg-card text-card-foreground',
        label: 'bg-card text-card-foreground',
        preview: 'Aa',
        note: 'One step above the page in both modes. Toolbars, cards and the log list all sit on it.',
    },
    {
        name: 'Primary',
        className: 'bg-primary text-primary-foreground',
        label: 'bg-primary text-primary-foreground',
        preview: 'Aa',
        note: 'Ink, not a colour. The primary action is the darkest thing in light mode and the lightest in dark — this product has no accent hue.',
    },
    {
        name: 'Secondary',
        className: 'bg-secondary text-secondary-foreground',
        label: 'bg-secondary text-secondary-foreground',
        preview: 'Aa',
        note: 'Quiet buttons, and the fill of an active severity chip.',
    },
    {
        name: 'Muted',
        className: 'bg-muted text-muted-foreground',
        label: 'bg-muted text-muted-foreground',
        preview: 'Aa',
        note: 'Timestamps, metadata and disabled copy.',
    },
    {
        name: 'Accent',
        className: 'bg-accent text-accent-foreground',
        label: 'bg-accent text-accent-foreground',
        preview: 'Aa',
        note: 'Hover and active states for rows and menus.',
    },
    {
        name: 'Destructive',
        className: 'bg-destructive text-destructive-foreground',
        label: 'bg-destructive text-destructive-foreground',
        preview: 'Aa',
        note: 'Delete team, revoke API key, error alerts. The one place a warm hue is allowed outside the severity ramp, because it warns about an action rather than describing a log.',
    },
    {
        name: 'Popover',
        className: 'bg-popover text-popover-foreground',
        label: 'bg-popover text-popover-foreground',
        preview: 'Aa',
        note: 'Dropdowns, selects and tooltips floating above the page.',
    },
    {
        name: 'Border',
        className: 'border-8 border-border bg-card text-card-foreground',
        label: 'border-border',
        preview: 'Aa',
        note: 'Hairlines between log rows, cards and toolbars — clearly darker than any surface.',
    },
    {
        name: 'Input',
        className: 'border-8 border-input bg-card text-card-foreground',
        label: 'border-input',
        preview: 'Aa',
        note: 'Field outlines, a step darker than the plain border so inputs read as inputs on a card.',
    },
    {
        name: 'Ring',
        className: 'bg-card text-card-foreground ring-4 ring-ring ring-inset',
        label: 'ring-ring',
        preview: 'Aa',
        note: 'Keyboard focus. A neutral step, never a colour — focus is a shape and a weight here, not a hue.',
    },
    {
        name: 'Sidebar',
        className: 'bg-sidebar text-sidebar-foreground',
        label: 'bg-sidebar text-sidebar-foreground',
        preview: 'Aa',
        note: 'The navigation rail, one step below the page so it separates from the content it frames.',
    },
];

/**
 * Chart series colours. These are defined per colour scheme, so the
 * swatches below intentionally change between light and dark.
 */
export const CHART_SWATCHES: Swatch[] = [
    {
        name: 'Chart 1',
        className: 'bg-chart-1',
        label: 'bg-chart-1',
        note: 'The tail gold. The first series a chart reaches for.',
    },
    {
        name: 'Chart 2',
        className: 'bg-chart-2',
        label: 'bg-chart-2',
        note: 'The tail teal. A full hue step from the first, never a lighter version of it.',
    },
    {
        name: 'Chart 3',
        className: 'bg-chart-3',
        label: 'bg-chart-3',
        note: 'The tail navy, lifted in dark mode so it holds on the dark card.',
    },
    {
        name: 'Chart 4',
        className: 'bg-chart-4',
        label: 'bg-chart-4',
        note: 'The tail crimson.',
    },
    {
        name: 'Chart 5',
        className: 'bg-chart-5',
        label: 'bg-chart-5',
        note: 'Crimson shifted toward magenta, so a five-series chart does not end on two reds.',
    },
];

/**
 * Usage notes for each severity bucket, keyed by level.
 */
export const SEVERITY_NOTES: Record<SeverityLevel, string> = {
    trace: 'Span-level noise. Achromatic on purpose — the quietest level sits below the ramp and gets no hue at all.',
    debug: 'The tail teal. Developer detail: present, but the coolest hue in the ramp.',
    info: 'The tail navy, opened up to a blue. The default, and the anchor the rest of the ramp is read against.',
    warn: 'The tail gold. Something is off but the request still succeeded.',
    error: 'The tail crimson. A request or job failed.',
    fatal: 'Crimson pushed toward magenta. The process went down — a hue away from error, not a darker shade of it, so the two loudest levels can never be confused at a glance.',
};

const demoBodies: Record<SeverityLevel, string> = {
    trace: 'span checkout.charge started attempt=1',
    debug: 'resolved 42 log rows from ClickHouse in 18ms',
    info: 'POST /api/v1/logs 202 project=checkout-api batch=128',
    warn: 'ingest batch throttled, retrying in 250ms queue_depth=4096',
    error: 'failed to flush batch to ClickHouse: connection reset by peer',
    fatal: 'ingest worker exited: cannot allocate buffer for 1.2GB batch',
};

const demoServices: Record<SeverityLevel, string> = {
    trace: 'checkout-api',
    debug: 'bilis-query',
    info: 'checkout-api',
    warn: 'bilis-ingest',
    error: 'bilis-ingest',
    fatal: 'bilis-ingest',
};

const severityNumbers: Record<SeverityLevel, number> = {
    trace: 1,
    debug: 5,
    info: 9,
    warn: 13,
    error: 17,
    fatal: 21,
};

/**
 * Build a demo log entry for the given severity bucket.
 */
export function demoLogEntry(
    level: SeverityLevel,
    minutesAgo: number,
): LogEntry {
    const timestamp = new Date(
        Date.UTC(2026, 7, 26, 9, 14, 0) - minutesAgo * 60_000,
    )
        .toISOString()
        .replace('T', ' ')
        .replace('Z', '');

    return {
        projectId: '1',
        timestamp,
        traceId: '4f2a9c1e7b3d48a5b6c0d1e2f3a4b5c6',
        spanId: 'a1b2c3d4e5f60718',
        severityText: level.toUpperCase(),
        severityNumber: severityNumbers[level],
        serviceName: demoServices[level],
        body: demoBodies[level],
        scopeName: 'bilis.ingest',
        scopeVersion: '0.4.1',
        resourceAttributes: {
            'deployment.environment': 'production',
            'host.name': 'ingest-worker-03',
        },
        logAttributes: {
            'http.route': '/api/v1/logs',
            'http.status_code': '202',
            'batch.size': '128',
        },
    };
}

/**
 * Build a demo histogram for the LogsHistogram showcase: forty-eight one-minute
 * buckets shaped like a real incident — steady info traffic, a warn ramp, then
 * a burst of errors that tails off.
 */
export function demoHistogram(): LogHistogram {
    const intervalSeconds = 60;
    const start = Date.UTC(2026, 7, 26, 8, 26, 0);

    const buckets = Array.from({ length: 48 }, (_, index) => {
        const spike = index >= 30 && index <= 38;
        const ramp = index >= 26 && index < 30;

        const counts: Record<SeverityLevel, number> = {
            trace: 2 + ((index * 5) % 4),
            debug: 9 + ((index * 7) % 11),
            info: 48 + ((index * 13) % 22),
            warn: ramp ? 14 + index - 26 : spike ? 26 : 1 + ((index * 3) % 3),
            error: spike ? 38 - Math.abs(34 - index) * 5 : 0,
            fatal: index === 34 ? 3 : 0,
        };

        const total = Object.values(counts).reduce(
            (sum, value) => sum + value,
            0,
        );

        return {
            bucket: new Date(start + index * intervalSeconds * 1_000)
                .toISOString()
                .replace('T', ' ')
                .replace('Z', ''),
            counts,
            total,
        };
    });

    return {
        buckets,
        intervalSeconds,
        total: buckets.reduce((sum, entry) => sum + entry.total, 0),
        unavailable: false,
    };
}

/**
 * Demo log volume for the charts section: the last seven days, bucketed by
 * severity, roughly shaped like a real week of ingest (quiet weekend, a
 * Thursday incident).
 */
export const CHART_VOLUME_DAYS: string[] = [
    'Aug 20',
    'Aug 21',
    'Aug 22',
    'Aug 23',
    'Aug 24',
    'Aug 25',
    'Aug 26',
];

export const CHART_VOLUME_BY_SEVERITY: Record<SeverityLevel, number[]> = {
    trace: [4200, 4400, 4100, 1800, 1600, 4600, 4900],
    debug: [2600, 2700, 2500, 1100, 1000, 2900, 3100],
    info: [8100, 8400, 7900, 3400, 3200, 8800, 9300],
    warn: [420, 460, 1240, 380, 310, 520, 610],
    error: [130, 150, 780, 90, 70, 180, 240],
    fatal: [2, 1, 34, 0, 0, 3, 6],
};

/**
 * Demo ingest rate for the charts section: accepted log records per second,
 * per project, over a twelve hour window.
 */
export const CHART_INGEST_HOURS: string[] = [
    '00:00',
    '02:00',
    '04:00',
    '06:00',
    '08:00',
    '10:00',
    '12:00',
    '14:00',
    '16:00',
    '18:00',
    '20:00',
    '22:00',
];

export const CHART_INGEST_SERIES: { name: string; values: number[] }[] = [
    {
        name: 'checkout-api',
        values: [180, 140, 120, 210, 640, 910, 980, 940, 870, 720, 480, 260],
    },
    {
        name: 'billing-worker',
        values: [90, 80, 70, 110, 240, 320, 360, 380, 340, 280, 190, 120],
    },
    {
        name: 'edge-proxy',
        values: [
            420, 380, 350, 470, 820, 1120, 1180, 1150, 1040, 880, 640, 480,
        ],
    },
    {
        name: 'search-indexer',
        values: [60, 55, 210, 240, 190, 160, 150, 320, 480, 260, 110, 70],
    },
    {
        name: 'notifications',
        values: [30, 25, 20, 45, 130, 210, 240, 230, 200, 170, 90, 50],
    },
];

/**
 * A bursty 24 hour ingest curve for the sparkline demo: quiet overnight, a
 * deploy spike mid-morning, the usual afternoon plateau.
 */
export const SPARKLINE_VOLUME_24H: number[] = [
    1420, 1180, 960, 820, 760, 910, 1640, 3280, 5120, 9840, 7260, 6180, 6640,
    7120, 6980, 7340, 6820, 5940, 4680, 3520, 2840, 2260, 1880, 1540,
];

/**
 * The matching error curve — flat for most of the day, then a burst that
 * lines up with the deploy spike above.
 */
export const SPARKLINE_ERRORS_24H: number[] = [
    0, 0, 2, 0, 0, 1, 0, 4, 18, 96, 74, 31, 12, 6, 3, 2, 9, 4, 1, 0, 0, 2, 0, 0,
];

/**
 * A single service's 24 hours for the overlay demo: a steady shipper whose
 * afternoon goes wrong, plus the error share of those same hours.
 */
export const SPARKLINE_SERVICE_24H: number[] = [
    620, 580, 540, 500, 470, 520, 880, 1640, 2180, 2040, 1960, 2100, 2260, 2180,
    1940, 1880, 2240, 2380, 1720, 1280, 1040, 900, 780, 660,
];

export const SPARKLINE_SERVICE_ERRORS_24H: number[] = [
    2, 0, 1, 0, 0, 3, 4, 9, 12, 6, 8, 5, 7, 4, 6, 210, 640, 880, 410, 120, 40,
    12, 6, 3,
];

/**
 * The hour each sparkline point covers, UTC — what a DitherSparkline needs
 * before it will show a tooltip on hover.
 */
export const SPARKLINE_HOUR_LABELS: string[] = Array.from(
    { length: 24 },
    (_, hour) => `${String(hour).padStart(2, '0')}:00`,
);

/**
 * The same buckets on the other clock — what the tooltip prints beside the
 * local label. Two hours behind, so the demo shows the pair doing its job.
 */
export const SPARKLINE_UTC_HOUR_LABELS: string[] = Array.from(
    { length: 24 },
    (_, hour) => `${String((hour + 22) % 24).padStart(2, '0')}:00 UTC`,
);

/**
 * Four API keys across three projects, spanning every state the bar has: a
 * quiet shipper, a busy one, one leaning on the ceiling, and one that has
 * reached it and is being answered with 429s.
 */
export const demoIngestRate: IngestRateUsage = {
    limit: 1200,
    disabled: false,
    keys: [
        {
            project: 'checkout-api',
            projectSlug: 'checkout-api',
            name: 'Production collector',
            keyPrefix: 'bilis_9fZ1qP',
            attempts: 1200,
            remaining: 0,
        },
        {
            project: 'checkout-api',
            projectSlug: 'checkout-api',
            name: 'Staging collector',
            keyPrefix: 'bilis_2kMv8L',
            attempts: 1010,
            remaining: 190,
        },
        {
            project: 'bilis-ingest',
            projectSlug: 'bilis-ingest',
            name: 'otlp-collector',
            keyPrefix: 'bilis_7hQr4T',
            attempts: 348,
            remaining: 852,
        },
        {
            project: 'payments-gateway',
            projectSlug: 'payments-gateway',
            name: 'Nightly batch',
            keyPrefix: 'bilis_5xBn1W',
            attempts: 3,
            remaining: 1197,
        },
    ],
};

/**
 * The same keys with BILIS_INGEST_RATE_LIMIT=0: nothing is counted, so every
 * bar rests and the row reads "no limit" instead of a fraction.
 */
export const demoIngestRateDisabled: IngestRateUsage = {
    limit: 0,
    disabled: true,
    keys: demoIngestRate.keys.map((key) => ({
        ...key,
        attempts: 0,
        remaining: 0,
    })),
};

/**
 * A team living comfortably inside the Free plan: room on every meter, so
 * every bar rests on the chart token and the card says nothing at the bottom.
 */
export const demoPlanUsage: PlanUsage = {
    plan: 'free',
    projects: { used: 2, limit: 3 },
    members: { used: 3, limit: 5 },
    alertRules: { used: 4, limit: 10 },
    events: {
        used: 21_480,
        limit: 100_000,
        logs: 18_840,
        spans: 2_640,
        since: '2026-09-02 00:00:00.000000',
        unavailable: false,
    },
    metricPoints: {
        used: 312_400,
        limit: 1_000_000,
        since: '2026-09-02 00:00:00',
        unavailable: false,
    },
    retentionDays: 30,
    requestsPerMinute: 1200,
    warnAtPercent: 80,
};

/**
 * The same team a fortnight later: the seats are spent and the day's events
 * and metric data points are past the warn threshold. Two hues, one
 * sentence, and still no gate.
 */
export const demoPlanUsageWarn: PlanUsage = {
    ...demoPlanUsage,
    members: { used: 5, limit: 5 },
    events: {
        ...demoPlanUsage.events,
        used: 64_000,
        logs: 56_800,
        spans: 7_200,
    },
    metricPoints: {
        ...demoPlanUsage.metricPoints,
        used: 846_000,
    },
};

/**
 * Over the allowance on volume. Nothing was dropped to produce this state —
 * that is the whole point of the sentence the card ends on.
 */
export const demoPlanUsageOver: PlanUsage = {
    ...demoPlanUsage,
    projects: { used: 4, limit: 3 },
    members: { used: 6, limit: 5 },
    alertRules: { used: 13, limit: 10 },
    events: {
        ...demoPlanUsage.events,
        used: 140_000,
        logs: 125_500,
        spans: 14_500,
    },
    metricPoints: {
        ...demoPlanUsage.metricPoints,
        used: 1_380_000,
    },
};

/**
 * ClickHouse could not answer. The two ClickHouse meters say "not measurable" rather
 * than drawing a zero, because not knowing is not the same as nothing.
 */
export const demoPlanUsageUnavailable: PlanUsage = {
    ...demoPlanUsage,
    events: {
        ...demoPlanUsage.events,
        used: 0,
        logs: 0,
        spans: 0,
        unavailable: true,
    },
    metricPoints: {
        ...demoPlanUsage.metricPoints,
        used: 0,
        unavailable: true,
    },
};

/**
 * A patch of the shape autofix actually produces: one small, defensive change
 * to the file the stack trace pointed at, against the project's own code.
 */
export const demoFixDiff = `diff --git a/app/Services/Billing/ChargeOrder.php b/app/Services/Billing/ChargeOrder.php
index 83db48f..bf269f4 100644
--- a/app/Services/Billing/ChargeOrder.php
+++ b/app/Services/Billing/ChargeOrder.php
@@ -18,9 +18,13 @@ class ChargeOrder
     public function handle(Order $order): Receipt
     {
-        $total = $order->lines->sum('amount');
+        if ($order->lines->isEmpty()) {
+            throw new EmptyOrder($order->id);
+        }
 
-        return $this->gateway->charge($total, $order->currency);
+        $total = $order->lines->sum('amount');
+
+        return $this->gateway->charge($total, $order->currency ?? 'EUR');
     }
 }
`;

/** A short excerpt of source, for the single-file rendering mode. */
export const demoFixExcerpt = `public function handle(Order $order): Receipt
{
    $total = $order->lines->sum('amount');

    return $this->gateway->charge($total, $order->currency);
}`;

/**
 * One agent session, end to end, in the schema Ayos emits: the same rows the
 * live stream appends and the persisted transcript replays.
 */
export const demoFixJobEvents: FixJobEvent[] = [
    {
        seq: 1,
        ts: '2026-08-27T09:12:01.000Z',
        type: 'phase',
        data: { state: 'cloning' },
    },
    {
        seq: 2,
        ts: '2026-08-27T09:12:04.000Z',
        type: 'phase',
        data: { state: 'cloning', done: true, duration_ms: 2333 },
    },
    {
        seq: 3,
        ts: '2026-08-27T09:12:04.000Z',
        type: 'phase',
        data: {
            state: 'queued',
            egress: ['api.anthropic.com', 'registry.npmjs.org'],
        },
    },
    {
        seq: 4,
        ts: '2026-08-27T09:12:19.000Z',
        type: 'agent_message',
        data: {
            text: 'The trace points at ChargeOrder::handle. An order with no lines sums to zero, and the gateway rejects a zero charge — that is the PaymentFailed we are seeing.',
        },
    },
    {
        seq: 5,
        ts: '2026-08-27T09:12:28.000Z',
        type: 'tool_call',
        data: {
            title: 'bash',
            input: {
                command: 'php artisan test --compact --filter=ChargeOrder',
            },
        },
    },
    {
        seq: 6,
        ts: '2026-08-27T09:12:31.000Z',
        type: 'tool_call',
        data: {
            title: 'read_file',
            input: {
                path: 'app/Services/Billing/ChargeOrder.php',
                lines: '1-40',
            },
        },
    },
    {
        seq: 7,
        ts: '2026-08-27T09:12:33.000Z',
        type: 'tool_result',
        data: { name: 'read_file', output: demoFixExcerpt },
    },
    {
        seq: 8,
        ts: '2026-08-27T09:13:02.000Z',
        type: 'test_output',
        data: {
            passed: true,
            output_tail:
                '  PASS  Tests\\Feature\\Billing\\ChargeOrderTest\n  ✓ it refuses an empty order\n\n  Tests:  14 passed (32 assertions)',
        },
    },
    {
        seq: 9,
        ts: '2026-08-27T09:13:10.000Z',
        type: 'done',
        data: { status: 'succeeded', summary: 'Guarded the empty-order case.' },
    },
];

/** The status ladder, in lifecycle order, as the jobs table renders it. */
export const demoFixJobStatuses: { status: FixJobStatus; label: string }[] = [
    { status: 'pending', label: 'Pending' },
    { status: 'dispatched', label: 'Dispatched' },
    { status: 'running', label: 'Running' },
    { status: 'validating', label: 'Validating' },
    { status: 'pr_opened', label: 'PR opened' },
    { status: 'merged', label: 'Merged' },
    { status: 'no_change', label: 'No change' },
    { status: 'rejected', label: 'Rejected' },
    { status: 'failed', label: 'Failed' },
    { status: 'timeout', label: 'Timeout' },
    { status: 'cancelled', label: 'Cancelled' },
];

/**
 * A team's model API keys, as the settings page and the new-job picker see
 * them: provider, label and the last four characters, never the key.
 */
export const demoLlmCredentials: TeamLlmCredential[] = [
    {
        id: 1,
        provider: 'anthropic',
        providerLabel: 'Anthropic',
        label: 'Production budget',
        hint: 'a91f',
        isDefault: true,
        lastUsedAt: '2026-08-27T09:14:00.000Z',
        createdAt: '2026-06-02T11:00:00.000Z',
    },
    {
        id: 2,
        provider: 'openrouter',
        providerLabel: 'OpenRouter',
        label: 'Experiments',
        hint: '4c7d',
        isDefault: false,
        lastUsedAt: null,
        createdAt: '2026-08-19T16:40:00.000Z',
    },
];

/**
 * Two repositories on one project, which is the case the service claim exists
 * for: the monolith takes everything nobody else named, and billing peeled off
 * into its own codebase.
 */
export const demoProjectRepositories: ProjectRepository[] = [
    {
        id: 1,
        repoFullName: 'acme/checkout',
        defaultBranch: 'main',
        autofixEnabled: true,
        testCmd: 'php artisan test --compact',
        maxConcurrent: 2,
        dailyBudget: 8,
        accountLogin: 'acme',
        services: ['*'],
        isCatchAll: true,
    },
    {
        id: 2,
        repoFullName: 'acme/billing',
        defaultBranch: 'trunk',
        autofixEnabled: true,
        testCmd: null,
        maxConcurrent: 1,
        dailyBudget: 5,
        accountLogin: 'acme',
        services: ['billing', 'billing-worker'],
        isCatchAll: false,
    },
];

/**
 * Three traces for the list demo: one healthy, one that failed, and one whose
 * spans have aged out from under its 90-day summary.
 */
export const DEMO_TRACES: TraceSummary[] = [
    {
        traceId: '5b8efff798038103d269b633813fc60c',
        rootName: 'POST /checkout',
        rootService: 'checkout',
        startedAt: '2026-08-30 09:14:02.184000000',
        endedAt: '2026-08-30 09:14:02.436000000',
        durationMs: 252,
        spanCount: 14,
        errorCount: 2,
        spansExpired: false,
    },
    {
        traceId: '9f2c41d0aa7b4e1290b3c7e5f10d8a44',
        rootName: 'GET /orders/41902',
        rootService: 'checkout',
        startedAt: '2026-08-30 09:13:47.902000000',
        endedAt: '2026-08-30 09:13:47.939000000',
        durationMs: 37,
        spanCount: 6,
        errorCount: 0,
        spansExpired: false,
    },
    {
        traceId: '3ac1be77045f4d0f8e6b21c9d4a70e13',
        rootName: 'ledger.settle',
        rootService: 'ledger',
        startedAt: '2026-07-02 22:41:10.005000000',
        endedAt: '2026-07-02 22:41:11.882000000',
        durationMs: 1877,
        spanCount: 21,
        errorCount: 0,
        spansExpired: true,
    },
];

/**
 * An hour of trace volume with one bad ten minutes in it, on the log
 * histogram's clock so the two strips line up in the showcase.
 */
export function demoTraceHistogram(): TraceHistogram {
    const intervalSeconds = 60;
    const start = Date.UTC(2026, 7, 26, 8, 26, 0);

    const buckets = Array.from({ length: 48 }, (_, index) => {
        const spike = index >= 30 && index <= 38;
        const traces = 22 + ((index * 7) % 9) + (spike ? 14 : 0);
        const errors = spike
            ? Math.max(1, 9 - Math.abs(34 - index) * 2)
            : index % 11 === 0
              ? 1
              : 0;

        return {
            at: new Date(start + index * intervalSeconds * 1_000)
                .toISOString()
                .replace('T', ' ')
                .replace('Z', ''),
            traces,
            errors,
        };
    });

    return {
        buckets,
        intervalSeconds,
        total: buckets.reduce((sum, bucket) => sum + bucket.traces, 0),
        errors: buckets.reduce((sum, bucket) => sum + bucket.errors, 0),
        unavailable: false,
    };
}

/**
 * One trace's spans, already flattened the way SpanTree hands them over: depth
 * assigned, depth-first order, and one span whose parent is deliberately not in
 * the set so the orphan case has something to draw.
 */
export const DEMO_SPANS: Span[] = [
    {
        timestamp: '2026-08-30 09:14:02.184000000',
        traceId: '5b8efff798038103d269b633813fc60c',
        spanId: 'eee19b7ec3c1b174',
        parentSpanId: '',
        name: 'POST /checkout',
        kind: 'Server',
        serviceName: 'checkout',
        durationMs: 252,
        statusCode: 'Error',
        statusMessage: 'checkout failed: payment declined',
        attributes: {
            'http.method': 'POST',
            'http.route': '/checkout',
            'http.status_code': '500',
        },
        events: [],
        /*
         * A root that is not really a root: its parent lives in a trace this
         * instance never received, named through a link. The waterfall marks the
         * row "linked parent" so the top of the chart is not mistaken for the
         * top of the work.
         */
        links: [
            {
                traceId: 'c41d0aa7b4e1290b3c7e5f10d8a449f2',
                spanId: '7c1f9a04bb62d3e5',
                traceState: '',
                attributes: { 'link.type': 'parent_of' },
            },
        ],
        childCount: 2,
        depth: 0,
    },
    {
        timestamp: '2026-08-30 09:14:02.191000000',
        traceId: '5b8efff798038103d269b633813fc60c',
        spanId: '0102030405060708',
        parentSpanId: 'eee19b7ec3c1b174',
        name: 'charge card',
        kind: 'Client',
        serviceName: 'payments',
        durationMs: 198,
        statusCode: 'Error',
        statusMessage: 'card declined',
        attributes: {
            'payment.provider': 'stripe',
            'payment.amount': '19.50',
            'order.id': '41902',
        },
        events: [
            {
                timestamp: '2026-08-30 09:14:02.310000000',
                name: 'retrying',
                attributes: { attempt: '3' },
            },
            {
                timestamp: '2026-08-30 09:14:02.388000000',
                name: 'exception',
                attributes: {
                    'exception.type': 'CardDeclinedException',
                    'exception.message': 'Insufficient funds',
                },
            },
        ],
        /*
         * Both link states in one span: the first target is a trace this
         * instance holds and can open, the second is one it does not.
         */
        links: [
            {
                traceId: '9f2c41d0aa7b4e1290b3c7e5f10d8a44',
                spanId: 'a1b2c3d4e5f60718',
                traceState: '',
                attributes: { 'link.type': 'follows_from' },
            },
            {
                traceId: 'd8a449f2c41d0aa7b4e1290b3c7e5f10',
                spanId: '0b1c2d3e4f506172',
                traceState: 'vendor=1',
                attributes: { 'link.type': 'parent_of' },
            },
        ],
        childCount: 1,
        depth: 1,
    },
    {
        timestamp: '2026-08-30 09:14:02.201000000',
        traceId: '5b8efff798038103d269b633813fc60c',
        spanId: '1112131415161718',
        parentSpanId: '0102030405060708',
        name: 'SELECT payment_methods',
        kind: 'Client',
        serviceName: 'payments',
        durationMs: 4.2,
        statusCode: 'Ok',
        statusMessage: '',
        attributes: {
            'db.system': 'postgresql',
            'db.table': 'payment_methods',
        },
        events: [],
        links: [],
        childCount: 0,
        depth: 2,
    },
    {
        timestamp: '2026-08-30 09:14:02.404000000',
        traceId: '5b8efff798038103d269b633813fc60c',
        spanId: '2122232425262728',
        parentSpanId: 'eee19b7ec3c1b174',
        name: 'ledger.reverse',
        kind: 'Producer',
        serviceName: 'ledger',
        durationMs: 21,
        statusCode: 'Unset',
        statusMessage: '',
        attributes: { 'messaging.system': 'rabbitmq' },
        events: [],
        links: [],
        childCount: 0,
        depth: 1,
    },
    {
        timestamp: '2026-08-30 09:14:02.418000000',
        traceId: '5b8efff798038103d269b633813fc60c',
        spanId: '3132333435363738',
        // A parent that is not in this set: the orphan case.
        parentSpanId: 'deadbeefdeadbeef',
        name: 'emit receipt',
        kind: 'Consumer',
        serviceName: 'notifications',
        durationMs: 0.6,
        statusCode: 'Unset',
        statusMessage: '',
        attributes: {},
        events: [],
        links: [],
        childCount: 0,
        depth: 0,
    },
];

/**
 * A trace from an instrumentation that names span *types*, not instances.
 *
 * Modelled on Claude Code's OTLP exporter, and the reason `spanLabel()` exists:
 * every one of these spans is correctly named per OpenTelemetry's own advice —
 * span names are meant to be low-cardinality — and a page of them says nothing.
 * Flip the waterfall to Raw here and the demo becomes the bug report.
 */
export const DEMO_AGENT_SPANS: Span[] = [
    {
        timestamp: '2026-08-30 12:03:01.833000000',
        traceId: '02e33a252526db18b8c37ce677ec4018',
        spanId: 'a03fd6149877f001',
        parentSpanId: '',
        name: 'claude_code.interaction',
        kind: 'Internal',
        serviceName: 'claude-code',
        durationMs: 235893,
        statusCode: 'Unset',
        statusMessage: '',
        attributes: {
            user_prompt: 'implement all mentioned, leverage sub-agents',
            user_prompt_length: '45',
            'interaction.sequence': '2',
            'span.type': 'interaction',
        },
        events: [],
        links: [],
        childCount: 3,
        depth: 0,
    },
    {
        timestamp: '2026-08-30 12:03:01.902000000',
        traceId: '02e33a252526db18b8c37ce677ec4018',
        spanId: 'a03fd6149877f002',
        parentSpanId: 'a03fd6149877f001',
        name: 'claude_code.llm_request',
        kind: 'Internal',
        serviceName: 'claude-code',
        durationMs: 13780,
        statusCode: 'Ok',
        statusMessage: '',
        // The full twenty-nine-key shape a real exporter sends, so the
        // attributes panel is exercised here rather than only in production:
        // enough keys to earn the filter, and two groups' worth of identity and
        // environment boilerplate to fold away.
        attributes: {
            'gen_ai.system': 'anthropic',
            'gen_ai.request.model': 'claude-opus-5[1m]',
            model: 'claude-opus-5[1m]',
            input_tokens: '2',
            output_tokens: '352',
            cache_creation_tokens: '1234',
            cache_read_tokens: '120212',
            stop_reason: 'tool_use',
            ttft_ms: '1023',
            speed: 'normal',
            attempt: '1',
            success: 'true',
            duration_ms: '13780',
            request_id: 'req_011CQx8kZ2p',
            client_request_id: '8d21f0c4bd7e4a1d9f3b',
            'llm_request.context': 'interaction',
            'session.id': '511d9f06-1008-4582-8751-bd58bf809138',
            'span.type': 'llm_request',
            'user.id':
                '0c19bf9175c76a54505e2f704f44af1e06c3b07a88ff8f3398789ff3138fc6fa',
            'user.email': 'samo@vrablik.eu',
            'user.account_uuid': 'ddeb8dbb-8ad8-46e6-ae7b-f04ea4385929',
            'organization.id': 'aac9e11f-32a1-4067-ae1c-36576c065a19',
            'host.name': 'Samuels-MacBook-Pro-2',
            'terminal.type': 'iTerm.app',
            'service.name': 'claude-code',
        },
        events: [],
        links: [],
        childCount: 0,
        depth: 1,
    },
    {
        timestamp: '2026-08-30 12:03:15.700000000',
        traceId: '02e33a252526db18b8c37ce677ec4018',
        spanId: 'a03fd6149877f003',
        parentSpanId: 'a03fd6149877f001',
        name: 'claude_code.tool',
        kind: 'Internal',
        serviceName: 'claude-code',
        durationMs: 3110,
        statusCode: 'Unset',
        statusMessage: '',
        attributes: {
            tool_name: 'Bash',
            full_command:
                'cat > internal/support/telemetry/traces.go <<\'EOF\'\npackage telemetry\n\nimport (\n\t"context"\n\t"go.opentelemetry.io/otel"\n)\n\nfunc Tracer() trace.Tracer {\n\treturn otel.Tracer("bilis")\n}\nEOF',
            'gen_ai.tool.call.id': 'toolu_01QQ',
        },
        events: [],
        links: [],
        childCount: 1,
        depth: 1,
    },
    {
        timestamp: '2026-08-30 12:03:15.703000000',
        traceId: '02e33a252526db18b8c37ce677ec4018',
        spanId: 'a03fd6149877f004',
        parentSpanId: 'a03fd6149877f003',
        name: 'claude_code.tool.blocked_on_user',
        kind: 'Internal',
        serviceName: 'claude-code',
        durationMs: 8.2,
        statusCode: 'Unset',
        statusMessage: '',
        attributes: { decision: 'accept', source: 'config' },
        events: [],
        links: [],
        childCount: 0,
        depth: 2,
    },
    {
        timestamp: '2026-08-30 12:03:19.100000000',
        traceId: '02e33a252526db18b8c37ce677ec4018',
        spanId: 'a03fd6149877f005',
        parentSpanId: 'a03fd6149877f001',
        name: 'claude_code.tool',
        kind: 'Internal',
        serviceName: 'claude-code',
        durationMs: 4407,
        statusCode: 'Error',
        statusMessage: 'tool execution failed',
        attributes: {
            tool_name: 'Agent',
            subagent_type: 'general-purpose',
            'gen_ai.tool.call.id': 'toolu_01RR',
            success: 'false',
            error: 'subagent exceeded its turn budget',
        },
        events: [],
        links: [],
        childCount: 0,
        depth: 1,
    },
];

export const DEMO_SERVICE_LATENCY: ServiceLatencyResult = {
    unavailable: false,
    rows: [
        {
            serviceName: 'checkout',
            spans: 18402,
            p95Ms: 241,
            p99Ms: 612,
            errors: 214,
            errorRate: 0.0116,
        },
        {
            serviceName: 'payments',
            spans: 12980,
            p95Ms: 198,
            p99Ms: 486,
            errors: 402,
            errorRate: 0.031,
        },
        {
            serviceName: 'ledger',
            spans: 9044,
            p95Ms: 42,
            p99Ms: 88,
            errors: 0,
            errorRate: 0,
        },
        {
            serviceName: 'notifications',
            spans: 3110,
            p95Ms: 6.4,
            p99Ms: 19,
            errors: 3,
            errorRate: 0.001,
        },
    ],
};

/** The panel's happy path: a failed trace with its spans intact. */
export const DEMO_TRACE_PANEL: TracePanelResult = {
    traceId: DEMO_TRACES[0].traceId,
    summary: DEMO_TRACES[0],
    spans: DEMO_SPANS,
    truncated: false,
    unavailable: false,
};

/** The designed state where a 90-day summary outlived its 30-day spans. */
export const DEMO_TRACE_PANEL_EXPIRED: TracePanelResult = {
    traceId: DEMO_TRACES[2].traceId,
    summary: DEMO_TRACES[2],
    spans: [],
    truncated: false,
    unavailable: false,
};

/** Thirty one-minute buckets, naive UTC as ClickHouse prints them. */
export const DEMO_METRIC_BUCKETS: string[] = Array.from(
    { length: 30 },
    (_, index) => `2026-09-25 10:${String(index).padStart(2, '0')}:00`,
);

/**
 * A deterministic wobble around a baseline, so the demo charts look like a
 * service rather than a sine wave and render identically on every load.
 */
function demoWave(
    base: number,
    swing: number,
    phase: number,
    decimals = 3,
): number[] {
    return DEMO_METRIC_BUCKETS.map((_, index) => {
        const value =
            base +
            swing * Math.sin((index + phase) / 3) +
            (swing / 3) * Math.cos((index * 7 + phase) / 5);

        return Number(Math.max(0, value).toFixed(decimals));
    });
}

export const DEMO_METRIC_CATALOG: MetricCatalog = {
    unavailable: false,
    metrics: [
        {
            name: 'http.server.request.duration',
            type: 'histogram',
            unit: 's',
            description: 'Duration of HTTP server requests.',
            services: ['checkout-api', 'orders-api'],
            monotonic: false,
            temporality: 2,
            points: 48_210,
        },
        {
            name: 'http.server.requests',
            type: 'sum',
            unit: '{request}',
            description: 'Requests handled, by route.',
            services: ['checkout-api', 'orders-api'],
            monotonic: true,
            temporality: 2,
            points: 36_904,
        },
        {
            name: 'process.memory.usage',
            type: 'sum',
            unit: 'By',
            description: 'The amount of physical memory in use.',
            services: ['checkout-api', 'orders-api', 'queue-worker'],
            monotonic: false,
            temporality: 2,
            points: 5_400,
        },
        {
            name: 'system.cpu.utilization',
            type: 'gauge',
            unit: '1',
            description: 'CPU time in use, as a fraction of capacity.',
            services: ['checkout-api', 'queue-worker'],
            monotonic: false,
            temporality: 0,
            points: 3_600,
        },
        {
            name: 'queue.jobs.pending',
            type: 'gauge',
            unit: '{job}',
            description: 'Jobs waiting on the default queue.',
            services: ['queue-worker'],
            monotonic: false,
            temporality: 0,
            points: 1_800,
        },
        {
            name: 'rpc.server.duration',
            type: 'summary',
            unit: 'ms',
            description: 'Client-computed quantiles of gRPC call duration.',
            services: ['payments'],
            monotonic: false,
            temporality: 0,
            points: 2_700,
        },
    ],
};

export const DEMO_METRIC_ATTRIBUTES: MetricAttributes = {
    unavailable: false,
    attributes: [
        {
            key: 'http.route',
            values: ['/checkout', '/orders/{id}', '/cart', '/health'],
        },
        { key: 'http.request.method', values: ['GET', 'POST', 'PUT'] },
        {
            key: 'http.response.status_code',
            values: ['200', '201', '404', '500'],
        },
        { key: 'service.version', values: ['2.4.1', '2.4.0'] },
    ],
};

function demoMetricResult(
    overrides: Partial<MetricSeriesResult>,
): MetricSeriesResult {
    return {
        metric: 'http.server.request.duration',
        type: 'histogram',
        kind: 'distribution',
        unit: 's',
        intervalSeconds: 60,
        buckets: DEMO_METRIC_BUCKETS,
        series: [],
        truncatedGroups: 0,
        droppedSeries: 0,
        approximate: false,
        unavailable: false,
        ...overrides,
    };
}

const DEMO_ROUTES = ['/checkout', '/orders/{id}', '/cart'];

/** A level: memory in use, averaged, with a scrape that never arrived. */
export const DEMO_METRIC_VALUE: MetricSeriesResult = demoMetricResult({
    metric: 'process.memory.usage',
    type: 'sum',
    kind: 'value',
    unit: 'By',
    series: [
        {
            label: 'avg',
            group: null,
            stat: 'avg',
            points: demoWave(310_000_000, 24_000_000, 2, 0).map(
                (value, index) => (index === 17 || index === 18 ? null : value),
            ),
        },
    ],
});

/** A counter's rate, split by route, with the tail of groups left off. */
export const DEMO_METRIC_RATE: MetricSeriesResult = demoMetricResult({
    metric: 'http.server.requests',
    type: 'sum',
    kind: 'rate',
    unit: '{request}',
    series: [
        ...DEMO_ROUTES.map((route, index): MetricSeries => ({
            label: route,
            group: route,
            stat: 'rate',
            points: demoWave(42 / (index + 1), 9 / (index + 1), index * 4, 2),
        })),
        {
            label: '/health',
            group: '/health',
            stat: 'rate',
            points: DEMO_METRIC_BUCKETS.map(() => 0.2),
        },
    ],
    truncatedGroups: 3,
});

/** Percentiles from histogram buckets, every stat drawn. */
export const DEMO_METRIC_DISTRIBUTION: MetricSeriesResult = demoMetricResult({
    series: [
        {
            label: 'p50',
            group: null,
            stat: 'p50',
            points: demoWave(0.042, 0.006, 1),
        },
        {
            label: 'p95',
            group: null,
            stat: 'p95',
            points: demoWave(0.21, 0.05, 1),
        },
        {
            label: 'p99',
            group: null,
            stat: 'p99',
            points: demoWave(0.64, 0.18, 1),
        },
    ],
});

/** The same histogram split by route: the percentile toggle picks the stat. */
export const DEMO_METRIC_DISTRIBUTION_GROUPED: MetricSeriesResult =
    demoMetricResult({
        series: DEMO_ROUTES.flatMap((route, index) =>
            (
                [
                    ['p50', 0.04],
                    ['p95', 0.2],
                    ['p99', 0.6],
                ] as const
            ).map(([stat, base]): MetricSeries => ({
                label: `${route} ${stat}`,
                group: route,
                stat,
                points: demoWave(
                    base * (1 + index * 0.6),
                    base * 0.2,
                    index * 3,
                ),
            })),
        ),
    });

/** A summary's own quantiles, averaged across series — approximate. */
export const DEMO_METRIC_SUMMARY: MetricSeriesResult = demoMetricResult({
    metric: 'rpc.server.duration',
    type: 'summary',
    kind: 'summary',
    unit: 'ms',
    series: [
        {
            label: 'p50',
            group: null,
            stat: 'p50',
            points: demoWave(12, 2, 5, 1),
        },
        {
            label: 'p90',
            group: null,
            stat: 'p90',
            points: demoWave(38, 7, 5, 1),
        },
        {
            label: 'p99',
            group: null,
            stat: 'p99',
            points: demoWave(120, 30, 5, 1),
        },
    ],
    approximate: true,
    droppedSeries: 2,
});

/** A metric that exists but reported nothing in this window. */
export const DEMO_METRIC_EMPTY: MetricSeriesResult = demoMetricResult({
    kind: null,
    buckets: [],
    series: [],
});

export const DEMO_METRIC_UNAVAILABLE: MetricSeriesResult = demoMetricResult({
    kind: null,
    buckets: [],
    unavailable: true,
});

/*
 * The Hosts tab: three machines as the server agent reports them — a busy
 * Docker host, a database box whose disk is nearly full, and a worker that
 * went quiet half an hour ago (no "now" figures, an old last-seen).
 */
const demoMinutesAgo = (minutes: number) =>
    new Date(Date.now() - minutes * 60_000).toISOString();

export const DEMO_HOSTS: HostList = {
    unavailable: false,
    hosts: [
        {
            name: 'vps-8d4cfe56',
            lastSeen: demoMinutesAgo(0.5),
            cpu: 0.62,
            memory: 0.81,
            disk: 0.47,
            diskMount: '/',
            load: 2.34,
            containers: 31,
        },
        {
            name: 'db-1',
            lastSeen: demoMinutesAgo(0.8),
            cpu: 0.18,
            memory: 0.58,
            disk: 0.93,
            diskMount: '/var/lib/postgresql',
            load: 0.41,
            containers: 0,
        },
        {
            name: 'worker-3',
            lastSeen: demoMinutesAgo(34),
            cpu: null,
            memory: null,
            disk: null,
            diskMount: null,
            load: null,
            containers: 0,
        },
    ],
};

/** A host's CPU as the curated chart draws it: utilization by state, in %. */
export const DEMO_HOST_CPU: MetricSeriesResult = demoMetricResult({
    metric: 'system.cpu.utilization',
    type: 'gauge',
    kind: 'value',
    unit: '%',
    series: (
        [
            ['idle', 38, 9],
            ['user', 44, 7],
            ['system', 12, 3],
            ['wait', 4, 2],
        ] as const
    ).map(([state, base, swing], index): MetricSeries => ({
        label: state,
        group: state,
        stat: 'avg',
        points: demoWave(base, swing, index * 3, 1),
    })),
});

/*
|--------------------------------------------------------------------------
| Issues
|--------------------------------------------------------------------------
*/

const ISSUE_NOW = Date.UTC(2026, 10, 7, 12, 0, 0);

const issueSeries = (peak: number, at: number) =>
    Array.from({ length: 24 }, (_, index) =>
        Math.max(0, Math.round(peak - Math.abs(at - index) * (peak / 6))),
    );

export const DEMO_ISSUES: IssueListItem[] = [
    {
        projectId: '1',
        projectSlug: 'checkout',
        projectName: 'Checkout',
        fingerprint:
            'a3f1c9e0b7d24c58a3f1c9e0b7d24c58a3f1c9e0b7d24c58a3f1c9e0b7d24c58',
        type: 'App\\Exceptions\\PaymentDeclined',
        message:
            'Card ending 4242 was declined by the issuer (insufficient_funds)',
        origin: 'app/Payments/ChargeCard.php:41 handle()',
        service: 'checkout-api',
        services: ['checkout-api'],
        environments: ['production'],
        firstSeen: ISSUE_NOW - 21 * 86_400_000,
        lastSeen: ISSUE_NOW - 4 * 60_000,
        lastIngested: ISSUE_NOW - 4 * 60_000,
        events: 18_240,
        users: 1_312,
        windowEvents: 2_418,
        windowUsers: 377,
        series: issueSeries(320, 20),
        status: 'unresolved',
        isNew: false,
        firstRelease: '2026.10.14',
        lastRelease: '2026.11.06',
    },
    {
        projectId: '1',
        projectSlug: 'checkout',
        projectName: 'Checkout',
        fingerprint:
            'b8e2d4f6a1c34e79b8e2d4f6a1c34e79b8e2d4f6a1c34e79b8e2d4f6a1c34e79',
        type: 'TypeError',
        message: "Cannot read properties of undefined (reading 'lineItems')",
        origin: 'src/cart/summary.ts:88:17',
        service: 'storefront',
        services: ['storefront'],
        environments: ['production', 'staging'],
        firstSeen: ISSUE_NOW - 3 * 3_600_000,
        lastSeen: ISSUE_NOW - 2 * 60_000,
        lastIngested: ISSUE_NOW - 2 * 60_000,
        events: 96,
        users: 41,
        windowEvents: 96,
        windowUsers: 41,
        series: issueSeries(40, 23),
        status: 'unresolved',
        isNew: true,
        firstRelease: 'web@4.12.0',
        lastRelease: 'web@4.12.0',
    },
    {
        projectId: '2',
        projectSlug: 'billing',
        projectName: 'Billing',
        fingerprint:
            'c4d9a2b7e1f05c36c4d9a2b7e1f05c36c4d9a2b7e1f05c36c4d9a2b7e1f05c36',
        type: 'Illuminate\\Database\\QueryException',
        message:
            'SQLSTATE[40001]: Serialization failure: 1213 Deadlock found when trying to get lock',
        origin: 'app/Ledger/PostEntries.php(112): App\\Ledger\\PostEntries->commit()',
        service: 'billing-worker',
        services: ['billing-worker'],
        environments: ['production'],
        firstSeen: ISSUE_NOW - 12 * 86_400_000,
        lastSeen: ISSUE_NOW - 50 * 60_000,
        lastIngested: ISSUE_NOW - 50 * 60_000,
        events: 412,
        users: 0,
        windowEvents: 37,
        windowUsers: 0,
        series: issueSeries(9, 14),
        status: 'regressed',
        isNew: false,
        firstRelease: '2026.10.25',
        lastRelease: '2026.11.06',
    },
];

/** An SDK event's structured frames: in-app context, library frames folded. */
export const DEMO_ISSUE_FRAMES: StackFrame[] = [
    {
        filename: 'app/Payments/ChargeCard.php',
        function: 'App\\Payments\\ChargeCard::handle',
        module: '',
        lineno: 41,
        colno: null,
        inApp: true,
        preContext: [
            '        $intent = $this->gateway->charge($order->total, $card);',
            '',
            "        if ($intent->status === 'declined') {",
            '            $order->markFailed($intent->reason);',
        ],
        contextLine:
            '            throw new PaymentDeclined($card->last4, $intent->reason);',
        postContext: ['        }', '', '        return $intent;', '    }'],
        raw: '',
    },
    ...[
        'vendor/laravel/framework/src/Illuminate/Pipeline/Pipeline.php',
        'vendor/laravel/framework/src/Illuminate/Routing/Router.php',
        'vendor/laravel/framework/src/Illuminate/Foundation/Http/Kernel.php',
    ].map((filename, index) => ({
        filename,
        function: ['Pipeline::then', 'Router::runRoute', 'Kernel::handle'][
            index
        ],
        module: '',
        lineno: [180, 803, 145][index],
        colno: null,
        inApp: false,
        preContext: [],
        contextLine: null,
        postContext: [],
        raw: '',
    })),
    {
        filename: 'app/Http/Controllers/CheckoutController.php',
        function: 'App\\Http\\Controllers\\CheckoutController::store',
        module: '',
        lineno: 88,
        colno: null,
        inApp: true,
        preContext: [],
        contextLine: null,
        postContext: [],
        raw: '',
    },
];

/** A printed V8 stack, the way an OTel log carries it. */
export const DEMO_ISSUE_TEXT_STACK = [
    "TypeError: Cannot read properties of undefined (reading 'lineItems')",
    '    at cartSummary (/srv/storefront/src/cart/summary.ts:88:17)',
    '    at renderCart (/srv/storefront/src/cart/render.ts:21:9)',
    '    at Layer.handle (/srv/storefront/node_modules/express/lib/router/layer.js:95:5)',
    '    at next (/srv/storefront/node_modules/express/lib/router/route.js:149:13)',
    '    at /srv/storefront/src/server.ts:44:3',
].join('\n');

export const DEMO_ISSUE_BREADCRUMBS: Breadcrumb[] = [
    {
        timestamp: '2026-11-07 11:56:02.910000000',
        type: 'http',
        category: 'http',
        level: 'info',
        message: 'POST https://api.stripe.test/v1/payment_intents',
        data: '{"status_code":402}',
    },
    {
        timestamp: '2026-11-07 11:56:02.412000000',
        type: 'query',
        category: 'query',
        level: 'info',
        message: 'update orders set status = ? where id = ?',
        data: '',
    },
    {
        timestamp: '2026-11-07 11:56:02.300000000',
        type: 'default',
        category: 'log',
        level: 'warning',
        message: 'Retrying charge with 3-D Secure',
        data: '',
    },
    {
        timestamp: '2026-11-07 11:56:01.980000000',
        type: 'navigation',
        category: 'navigation',
        level: 'info',
        message: '/cart → /checkout/pay',
        data: '',
    },
    {
        timestamp: '2026-11-07 11:56:01.450000000',
        type: 'default',
        category: 'auth',
        level: 'error',
        message: 'Session token near expiry',
        data: '',
    },
];

export const DEMO_ISSUE_TAGS: IssueTagResult = {
    unavailable: false,
    sampled: 2000,
    tags: [
        {
            key: 'deployment.environment',
            total: 2418,
            values: [{ value: 'production', count: 2418 }],
        },
        {
            key: 'service.version',
            total: 2418,
            values: [
                { value: '2026.11.06', count: 1990 },
                { value: '2026.11.04', count: 401 },
                { value: '2026.10.29', count: 27 },
            ],
        },
        {
            key: 'browser.name',
            total: 1802,
            values: [
                { value: 'Chrome', count: 1104 },
                { value: 'Safari', count: 560 },
                { value: 'Firefox', count: 138 },
            ],
        },
        {
            key: 'user',
            total: 2210,
            values: [
                { value: 'cus_9fK2', count: 48 },
                { value: 'cus_1aQ7', count: 31 },
                { value: 'cus_7pL0', count: 12 },
            ],
        },
    ],
};

export function demoIssueHistograms(): IssueHistograms {
    const hour = 3_600;
    const dayStart = Math.floor(ISSUE_NOW / 1000 / hour) * hour - 23 * hour;
    const monthStart =
        Math.floor(ISSUE_NOW / 1000 / 86_400) * 86_400 - 29 * 86_400;

    return {
        day: {
            intervalSeconds: hour,
            unavailable: false,
            buckets: Array.from({ length: 24 }, (_, index) => {
                const events =
                    40 +
                    ((index * 13) % 30) +
                    (index >= 18 ? 160 - (23 - index) * 18 : 0);

                return {
                    bucket: dayStart + index * hour,
                    events,
                    users: Math.round(events / 6),
                };
            }),
        },
        month: {
            intervalSeconds: 86_400,
            unavailable: false,
            buckets: Array.from({ length: 30 }, (_, index) => {
                const events =
                    index < 9
                        ? 0
                        : 300 + ((index * 97) % 400) + (index > 25 ? 1200 : 0);

                return {
                    bucket: monthStart + index * 86_400,
                    events,
                    users: Math.round(events / 7),
                };
            }),
        },
    };
}

/**
 * The issue page's headline for the first demo issue, as `issues.show` sends
 * it: the list row's summary plus where it stands.
 */
export const DEMO_ISSUE_DETAIL: IssueDetail = {
    projectId: '1',
    projectSlug: 'checkout',
    projectName: 'Checkout',
    fingerprint: DEMO_ISSUES[0].fingerprint,
    type: DEMO_ISSUES[0].type,
    message: DEMO_ISSUES[0].message,
    origin: DEMO_ISSUES[0].origin,
    service: 'checkout-api',
    services: ['checkout-api'],
    environments: ['production', 'staging'],
    firstSeen: ISSUE_NOW - 21 * 86_400_000,
    lastSeen: ISSUE_NOW - 4 * 60_000,
    lastIngested: ISSUE_NOW - 4 * 60_000,
    events: 18_240,
    users: 1_312,
    firstRelease: 'checkout@2026.10.14',
    lastRelease: 'checkout@2026.11.06',
    status: 'regressed',
    resolvedAt: new Date(ISSUE_NOW - 3 * 86_400_000).toISOString(),
    statusChangedBy: 'Ana Novak',
    statusChangedAt: new Date(ISSUE_NOW - 3 * 86_400_000).toISOString(),
};

/** One stored occurrence of that issue, carrying request, user and runtime context. */
export const DEMO_ISSUE_EVENT_ROW: LogEntry = {
    projectId: '1',
    timestamp: '2026-11-07 11:56:02.418000000',
    traceId: '4f2a9c1e7b3d48a5b6c0d1e2f3a4b5c6',
    spanId: 'a1b2c3d4e5f60718',
    severityText: 'ERROR',
    severityNumber: 17,
    serviceName: 'checkout-api',
    body: DEMO_ISSUES[0].message,
    scopeName: 'bilis.envelope',
    scopeVersion: '1.0.0',
    resourceAttributes: {
        'service.version': 'checkout@2026.11.06',
        'deployment.environment': 'production',
        'host.name': 'checkout-web-02',
        'process.runtime.name': 'php',
        'process.runtime.version': '8.4.12',
    },
    logAttributes: {
        'event.id': '9b1f0c2d7e8a4b3c9d0e1f2a3b4c5d6e',
        'exception.type': DEMO_ISSUES[0].type,
        'exception.message': DEMO_ISSUES[0].message,
        'exception.handled': 'false',
        'exception.mechanism': 'laravel',
        'http.request.method': 'POST',
        'url.path': '/checkout/confirm',
        'http.response.status_code': '500',
        'user.id': '48211',
        'user.email': 'jo@example.com',
        'tag.payment.provider': 'stripe',
        'tag.locale': 'sk_SK',
        'context.order.id': 'ord_7Hq2kd',
        'context.order.total': '149.90 EUR',
        'messaging.batch.size': '1',
        'code.namespace': 'App\\Payments\\ChargeCard',
    },
};

export const DEMO_ISSUE_EVENT: IssueEvent = {
    row: DEMO_ISSUE_EVENT_ROW,
    eventKey: '1730980562418',
    hasOlder: true,
    hasNewer: false,
    unavailable: false,
    expired: false,
};

export const DEMO_ISSUE_RECENT_EVENTS: IssueEventList = {
    unavailable: false,
    rows: [
        ['2026-11-07 11:56:02.418000000', '1730980562418', 'jo@example.com'],
        ['2026-11-07 11:41:37.090000000', '1730979697090', '48207'],
        ['2026-11-07 10:12:55.731000000', '1730974375731', ''],
    ].map(([timestamp, eventKey, user]) => ({
        timestamp,
        eventKey,
        eventId: eventKey,
        serviceName: 'checkout-api',
        traceId: '',
        release: 'checkout@2026.11.06',
        environment: 'production',
        user,
        message: DEMO_ISSUES[0].message,
    })),
};

/** Autofix switched off for the deployment, so no fix button is offered. */
export const DEMO_AUTOFIX_OFF: LogAutofixState = {
    enabled: false,
    connected: false,
    projects: {},
    credentials: [],
};

/*
 * Alerting. Times are relative to a fixed instant so the demo reads the same
 * on every load; the rows that say "for 12m" are given this clock.
 */
export const DEMO_ALERT_NOW = Date.parse('2026-11-08T12:00:00Z');

const alertMinutesAgo = (minutes: number) =>
    new Date(DEMO_ALERT_NOW - minutes * 60_000).toISOString();

export const DEMO_ALERT_RULES: AlertRuleSummary[] = [
    {
        id: 101,
        name: 'Checkout error spike',
        source: 'logs',
        query: {
            filters: {
                services: ['checkout-api'],
                severities: ['error', 'fatal'],
            },
            aggregation: 'count',
            group_by: 'service.name',
        },
        condition: '>',
        threshold: 25,
        windowSeconds: 300,
        intervalSeconds: 60,
        forSeconds: 0,
        severity: 'critical',
        enabled: true,
        mutedUntil: null,
        health: 'ok',
        lastError: null,
        lastEvaluatedAt: alertMinutesAgo(1),
        firing: 1,
        pending: 0,
        template: false,
        why: null,
        customized: false,
        channels: [
            { id: 1, name: '#alerts', type: 'slack', enabled: true },
            { id: 2, name: 'On-call inbox', type: 'email', enabled: true },
        ],
    },
    {
        id: 102,
        name: 'Payments p95 latency',
        source: 'traces',
        query: {
            filters: { services: ['payments-api'], kind: 'Server' },
            aggregation: 'p95',
        },
        condition: '>',
        threshold: 500,
        windowSeconds: 300,
        intervalSeconds: 60,
        forSeconds: 300,
        severity: 'warning',
        enabled: true,
        mutedUntil: null,
        health: 'ok',
        lastError: null,
        lastEvaluatedAt: alertMinutesAgo(1),
        firing: 0,
        pending: 1,
        template: false,
        why: null,
        customized: false,
        channels: [{ id: 1, name: '#alerts', type: 'slack', enabled: true }],
    },
    {
        id: 103,
        name: 'Host CPU above 90%',
        source: 'metrics',
        query: {
            metric: 'system.cpu.utilization',
            aggregation: 'avg',
            group_by: 'host.name',
        },
        condition: '>',
        threshold: 0.9,
        windowSeconds: 600,
        intervalSeconds: 300,
        forSeconds: 600,
        severity: 'warning',
        enabled: true,
        mutedUntil: '2026-11-08T18:00:00Z',
        health: 'err',
        lastError: 'ClickHouse timed out after 10s',
        lastEvaluatedAt: alertMinutesAgo(4),
        // A rule that cannot read keeps every series as it was: still firing.
        firing: 1,
        pending: 0,
        template: false,
        why: null,
        customized: false,
        channels: [],
    },
    {
        id: 104,
        name: 'Auth failure ratio',
        source: 'logs',
        query: {
            filters: { services: ['auth'], search: 'invalid credentials' },
            aggregation: 'ratio',
        },
        condition: '>=',
        threshold: 0.05,
        windowSeconds: 900,
        intervalSeconds: 300,
        forSeconds: 0,
        severity: 'info',
        enabled: false,
        mutedUntil: null,
        health: 'unknown',
        lastError: null,
        lastEvaluatedAt: null,
        firing: 0,
        pending: 0,
        template: false,
        why: null,
        customized: false,
        channels: [
            { id: 3, name: 'Incident bridge', type: 'webhook', enabled: false },
        ],
    },
    {
        id: 105,
        name: 'Error logs spiking',
        source: 'logs',
        query: {
            filters: { severities: ['error', 'fatal'] },
            aggregation: 'count',
            group_by: 'service.name',
            compare: { offset_seconds: 604800 },
            min_events: 20,
        },
        condition: '>',
        threshold: 3,
        windowSeconds: 600,
        intervalSeconds: 300,
        forSeconds: 0,
        severity: 'warning',
        enabled: true,
        mutedUntil: null,
        health: 'ok',
        lastError: null,
        lastEvaluatedAt: alertMinutesAgo(2),
        firing: 1,
        pending: 0,
        template: true,
        why: 'A service logging three times its usual errors is usually a bad deploy or a failing dependency.',
        customized: false,
        channels: [{ id: 4, name: 'Team email', type: 'email', enabled: true }],
    },
    {
        id: 106,
        name: 'Disk almost full',
        source: 'metrics',
        query: {
            metric: 'system.filesystem.utilization',
            aggregation: 'max',
            group_by: 'host.name',
        },
        condition: '>',
        threshold: 0.9,
        windowSeconds: 600,
        intervalSeconds: 300,
        forSeconds: 600,
        severity: 'critical',
        enabled: true,
        mutedUntil: null,
        health: 'ok',
        lastError: null,
        lastEvaluatedAt: alertMinutesAgo(3),
        firing: 1,
        pending: 0,
        template: true,
        why: 'A full disk stops databases and log writers without warning.',
        customized: true,
        channels: [{ id: 4, name: 'Team email', type: 'email', enabled: true }],
    },
];

/** The Templates tab: one of each status. */
export const DEMO_ALERT_TEMPLATES: AlertTemplateSummary[] = [
    {
        key: 'logs.error_spike',
        name: 'Error spike',
        why: 'A service logged more than three times as many errors as in the same ten minutes last week.',
        requires: 'logs',
        source: 'logs',
        query: {
            filters: { severities: ['error', 'fatal'] },
            aggregation: 'count',
            group_by: 'service.name',
            compare: { offset_seconds: 604_800 },
            min_events: 20,
        },
        condition: '>',
        threshold: 3,
        windowSeconds: 600,
        intervalSeconds: 300,
        forSeconds: 0,
        severity: 'warning',
        status: 'on',
        ruleId: 101,
        customized: false,
    },
    {
        key: 'traces.error_rate',
        name: 'High error rate',
        why: 'More than 5% of the requests a service handled failed for five minutes.',
        requires: 'traces',
        source: 'traces',
        query: {
            filters: { kind: 'Server' },
            aggregation: 'error_ratio',
            group_by: 'service.name',
            min_events: 50,
        },
        condition: '>',
        threshold: 0.05,
        windowSeconds: 600,
        intervalSeconds: 300,
        forSeconds: 300,
        severity: 'critical',
        status: 'off',
        ruleId: 102,
        customized: true,
    },
    {
        key: 'hosts.disk_full',
        name: 'Disk almost full',
        why: 'A filesystem on a host has been more than 90% full for ten minutes.',
        requires: 'hosts',
        source: 'metrics',
        query: {
            metric: 'system.filesystem.utilization',
            aggregation: 'max',
            group_by: 'host.name',
        },
        condition: '>',
        threshold: 0.9,
        windowSeconds: 600,
        intervalSeconds: 300,
        forSeconds: 600,
        severity: 'critical',
        status: 'available',
        ruleId: null,
        customized: false,
    },
];

export const DEMO_ALERT_INSTANCES: AlertInstanceSummary[] = [
    {
        id: 501,
        ruleId: 101,
        ruleName: 'Checkout error spike',
        source: 'logs',
        query: { aggregation: 'count', group_by: 'service.name' },
        condition: '>',
        threshold: 25,
        severity: 'critical',
        muted: false,
        labels: { 'service.name': 'checkout-api' },
        state: 'firing',
        value: 87,
        activeAt: alertMinutesAgo(12),
        firedAt: alertMinutesAgo(12),
    },
    {
        id: 502,
        ruleId: 102,
        ruleName: 'Payments p95 latency',
        source: 'traces',
        query: { aggregation: 'p95' },
        condition: '>',
        threshold: 500,
        severity: 'warning',
        muted: false,
        labels: {},
        state: 'pending',
        value: 742.5,
        activeAt: alertMinutesAgo(3),
        firedAt: null,
    },
    {
        id: 503,
        ruleId: 103,
        ruleName: 'Host CPU above 90%',
        source: 'metrics',
        query: { aggregation: 'avg', metric: 'system.cpu.utilization' },
        condition: '>',
        threshold: 0.9,
        severity: 'warning',
        muted: true,
        labels: { 'host.name': 'worker-3' },
        state: 'firing',
        value: 0.9731,
        activeAt: alertMinutesAgo(95),
        firedAt: alertMinutesAgo(85),
    },
];

export const DEMO_ALERT_EVENTS: AlertEventSummary[] = [
    {
        id: 9001,
        type: 'firing',
        ruleId: 101,
        ruleName: 'Checkout error spike',
        source: 'logs',
        query: { aggregation: 'count' },
        condition: '>',
        labels: { 'service.name': 'checkout-api' },
        value: 87,
        threshold: 25,
        occurredAt: alertMinutesAgo(12),
        headline: 'The value is 87, above the threshold of 25.',
        href: '/acme/logs?service=checkout-api',
        examples: [
            {
                title: 'PaymentDeclined: card_declined (insufficient_funds)',
                count: 61,
                service: 'checkout-api',
                detail: null,
                trace_id: '0af7651916cd43dd8448eb211c80319c',
            },
            {
                title: 'Stripe webhook signature mismatch',
                count: 19,
                service: 'checkout-api',
                detail: null,
                trace_id: null,
            },
            {
                title: 'Redis connection reset by peer',
                count: 7,
                service: 'checkout-api',
                detail: null,
                trace_id: null,
            },
        ],
    },
    {
        id: 9002,
        type: 'resolved',
        ruleId: 102,
        ruleName: 'Payments p95 latency',
        source: 'traces',
        query: { aggregation: 'p95' },
        condition: '>',
        labels: {},
        value: 312,
        threshold: 500,
        occurredAt: alertMinutesAgo(48),
        headline: 'Resolved: the value is back to 312.',
        href: '/acme/traces?service=payments-api',
        examples: [],
    },
    {
        id: 9003,
        type: 'rule_error',
        ruleId: 103,
        ruleName: 'Host CPU above 90%',
        source: 'metrics',
        query: { aggregation: 'avg', metric: 'system.cpu.utilization' },
        condition: '>',
        labels: {},
        value: null,
        threshold: 0.9,
        occurredAt: alertMinutesAgo(4),
        headline:
            'The rule could not be evaluated: ClickHouse timed out after 10s',
        href: null,
        examples: [],
    },
    {
        id: 9004,
        type: 'firing',
        ruleId: null,
        ruleName: null,
        source: null,
        query: null,
        condition: null,
        labels: { 'service.name': 'search' },
        value: 41,
        threshold: 20,
        occurredAt: alertMinutesAgo(1440),
        headline: 'The value is 41, above the threshold of 20.',
        href: null,
        examples: [],
    },
    {
        id: 9005,
        type: 'issue_new',
        ruleId: null,
        ruleName: null,
        source: null,
        query: null,
        condition: null,
        labels: { 'service.name': 'checkout-api' },
        value: null,
        threshold: null,
        occurredAt: alertMinutesAgo(26),
        headline:
            "New issue in checkout-api: TypeError: Cannot read properties of undefined (reading 'total')",
        href: '/acme/issues/7f3a9c2e',
        examples: [],
    },
];

/** What an error-spike rule's window held: messages and spans behind a reading. */
export const DEMO_ALERT_EXAMPLES: AlertExample[] = [
    {
        title: 'Failed to write OTLP metrics to ClickHouse.',
        count: 333,
        service: 'bilis',
        detail: null,
        trace_id: null,
    },
    {
        title: 'Failed to write log records to ClickHouse.',
        count: 13,
        service: 'bilis',
        detail: null,
        trace_id: '0af7651916cd43dd8448eb211c80319c',
    },
    {
        title: 'POST /api/v1/metrics',
        count: 120,
        service: 'ingest',
        detail: '9 failed · p95 1.2 s',
        trace_id: '4bf92f3577b34da6a3ce929d0e0e4736',
    },
];

export const DEMO_NOTIFICATION_CHANNELS: NotificationChannelSummary[] = [
    {
        id: 1,
        type: 'slack',
        name: '#alerts',
        enabled: true,
        issueEvents: true,
        uptimeEvents: true,
        target: 'hooks.slack.com (URL hidden)',
        recipients: null,
        addresses: [],
        host: 'hooks.slack.com',
        hasSecret: false,
        lastFailedAt: null,
        lastError: null,
    },
    {
        id: 2,
        type: 'email',
        name: 'On-call inbox',
        enabled: true,
        issueEvents: false,
        uptimeEvents: false,
        target: 'oncall@acme.dev, sre@acme.dev +1',
        recipients: null,
        addresses: ['oncall@acme.dev', 'sre@acme.dev', 'cto@acme.dev'],
        host: null,
        hasSecret: false,
        lastFailedAt: null,
        lastError: null,
    },
    {
        id: 3,
        type: 'webhook',
        name: 'Incident bridge',
        enabled: false,
        issueEvents: false,
        uptimeEvents: false,
        target: 'ops.acme.dev (URL hidden)',
        recipients: null,
        addresses: [],
        host: 'ops.acme.dev',
        hasSecret: true,
        lastFailedAt: alertMinutesAgo(180),
        lastError: 'The endpoint answered HTTP 410.',
    },
];

/**
 * 24 hours of a grouped error count in 15-minute buckets: checkout spikes
 * twice over the line, billing stays under it.
 */
export const DEMO_ALERT_PREVIEW: AlertPreviewResult = (() => {
    const step = 900;
    const start = Math.floor(DEMO_ALERT_NOW / 1000 / step) * step - 96 * step;
    const checkout = (index: number) =>
        Math.round(
            8 +
                4 * Math.sin(index / 5) +
                (index >= 38 && index <= 42
                    ? 30 - Math.abs(40 - index) * 6
                    : 0) +
                (index >= 80 && index <= 85 ? 24 : 0),
        );
    const billing = (index: number) => Math.round(5 + 3 * Math.cos(index / 7));

    return {
        series: [
            {
                labels: { 'service.name': 'checkout-api' },
                points: Array.from({ length: 96 }, (_, index) => [
                    start + index * step,
                    checkout(index),
                ]),
            },
            {
                labels: { 'service.name': 'billing-worker' },
                points: Array.from({ length: 96 }, (_, index) => [
                    start + index * step,
                    index === 60 ? null : billing(index),
                ]),
            },
        ],
        unavailable: false,
        reason: null,
        stepSeconds: 900,
        windowSeconds: 300,
        scaled: true,
    };
})();

/**
 * The dashboard's "Needs attention" list: two firing (critical first), one
 * pending, from a template comparison, a utilization gauge and a percentile.
 */
export const DEMO_NEEDS_ATTENTION: NeedsAttentionList = {
    items: [
        {
            id: 601,
            ruleId: 106,
            ruleName: 'Disk almost full',
            source: 'metrics',
            query: {
                aggregation: 'max',
                metric: 'system.filesystem.utilization',
                group_by: 'host.name',
            },
            condition: '>',
            threshold: 0.9,
            severity: 'critical',
            muted: false,
            labels: { 'host.name': 'db-1' },
            state: 'firing',
            value: 0.93,
            activeAt: alertMinutesAgo(48),
            firedAt: alertMinutesAgo(38),
            explorerHref: '/acme/metrics?metric=system.filesystem.utilization',
            ruleHref: '/acme/alerts/106/edit',
        },
        {
            id: 602,
            ruleId: 105,
            ruleName: 'Error logs spiking',
            source: 'logs',
            query: {
                aggregation: 'count',
                group_by: 'service.name',
                compare: { offset_seconds: 604800 },
                min_events: 20,
            },
            condition: '>',
            threshold: 3,
            severity: 'warning',
            muted: false,
            labels: { 'service.name': 'checkout-api' },
            state: 'firing',
            value: 4.2,
            activeAt: alertMinutesAgo(12),
            firedAt: alertMinutesAgo(12),
            explorerHref: '/acme/logs?service=checkout-api',
            ruleHref: '/acme/alerts/105/edit',
        },
        {
            id: 603,
            ruleId: 102,
            ruleName: 'Payments p95 latency',
            source: 'traces',
            query: { aggregation: 'p95' },
            condition: '>',
            threshold: 500,
            severity: 'warning',
            muted: false,
            labels: { 'service.name': 'payments-api' },
            state: 'pending',
            value: 812,
            activeAt: alertMinutesAgo(3),
            firedAt: null,
            explorerHref: '/acme/traces?service=payments-api',
            ruleHref: '/acme/alerts/102/edit',
        },
    ],
    total: 3,
    firing: 2,
};

/**
 * A compared rule's preview: each point is the error count divided by the
 * same 15 minutes last week, so 1 is a normal day and the line crosses 3×
 * once, in the afternoon.
 */
export const DEMO_ALERT_COMPARE_PREVIEW: AlertPreviewResult = (() => {
    const step = 900;
    const start = Math.floor(DEMO_ALERT_NOW / 1000 / step) * step - 96 * step;
    const ratio = (index: number) =>
        Number(
            (
                1 +
                0.25 * Math.sin(index / 4) +
                (index >= 70 && index <= 76
                    ? 3.2 - Math.abs(73 - index) * 0.6
                    : 0)
            ).toFixed(2),
        );

    return {
        series: [
            {
                labels: { 'service.name': 'checkout-api' },
                points: Array.from({ length: 96 }, (_, index) => [
                    start + index * step,
                    ratio(index),
                ]),
            },
        ],
        unavailable: false,
        reason: null,
        stepSeconds: 900,
        windowSeconds: 600,
        scaled: false,
    };
})();

/*
 * Uptime: three checks from three probe regions. The clock is pinned so the
 * bars and the chart never shift between visits.
 */
export const DEMO_UPTIME_NOW = Date.parse('2026-12-18T12:00:00Z');

const uptimeMinutesAgo = (minutes: number) =>
    new Date(DEMO_UPTIME_NOW - minutes * 60_000).toISOString();

/** `days` daily bars ending today; `troubled` maps days-ago to uptime %. */
export function demoUptimeDays(
    days: number,
    troubled: Record<number, number> = {},
    watchedDays = days,
): UptimeDailyBar[] {
    return Array.from({ length: days }, (_, index) => {
        const daysAgo = days - 1 - index;
        const date = new Date(DEMO_UPTIME_NOW - daysAgo * 86_400_000)
            .toISOString()
            .slice(0, 10);

        if (daysAgo >= watchedDays) {
            return { date, uptime: null, downSeconds: 0 };
        }

        const uptime = troubled[daysAgo] ?? 100;

        return {
            date,
            uptime,
            downSeconds: Math.round(((100 - uptime) / 100) * 86_400),
        };
    });
}

export const DEMO_UPTIME_CHECKS: UptimeCheckRow[] = [
    {
        id: 41,
        name: 'Checkout API',
        url: 'https://api.acme.dev/health',
        host: 'api.acme.dev',
        method: 'GET',
        interval: 60,
        project: { id: 1, name: 'Storefront', slug: 'storefront' },
        state: 'down',
        stateChangedAt: uptimeMinutesAgo(7),
        enabled: true,
        pausedAt: null,
        mutedUntil: null,
        failingRegions: ['eu-west', 'us-east'],
        lastCheckedAt: uptimeMinutesAgo(1),
        lastResponseMs: null,
        lastStatusCode: 503,
        lastError: null,
        tlsExpiresAt: uptimeMinutesAgo(-60 * 24 * 41),
        tlsDaysLeft: 41,
        createdAt: uptimeMinutesAgo(60 * 24 * 120),
        uptime30d: 99.907,
        daily: demoUptimeDays(30, { 0: 99.514, 9: 99.93, 22: 97.778 }),
    },
    {
        id: 42,
        name: 'Search',
        url: 'https://search.acme.dev/api/ping?deep=1',
        host: 'search.acme.dev',
        method: 'POST',
        interval: 60,
        project: { id: 1, name: 'Storefront', slug: 'storefront' },
        state: 'degraded',
        stateChangedAt: uptimeMinutesAgo(3),
        enabled: true,
        pausedAt: null,
        mutedUntil: uptimeMinutesAgo(-55),
        failingRegions: ['ap-southeast'],
        lastCheckedAt: uptimeMinutesAgo(1),
        lastResponseMs: 1240,
        lastStatusCode: 200,
        lastError: null,
        tlsExpiresAt: uptimeMinutesAgo(-60 * 24 * 9),
        tlsDaysLeft: 9,
        createdAt: uptimeMinutesAgo(60 * 24 * 60),
        uptime30d: 99.999,
        daily: demoUptimeDays(30, { 0: 99.982 }),
    },
    {
        id: 43,
        name: 'Marketing site',
        url: 'https://acme.dev/',
        host: 'acme.dev',
        method: 'HEAD',
        interval: 300,
        project: { id: 2, name: 'Website', slug: 'website' },
        state: 'up',
        stateChangedAt: uptimeMinutesAgo(60 * 24 * 12),
        enabled: true,
        pausedAt: null,
        mutedUntil: null,
        failingRegions: [],
        lastCheckedAt: uptimeMinutesAgo(2),
        lastResponseMs: 182.4,
        lastStatusCode: 200,
        lastError: null,
        tlsExpiresAt: uptimeMinutesAgo(-60 * 24 * 2),
        tlsDaysLeft: 2,
        createdAt: uptimeMinutesAgo(60 * 24 * 18),
        uptime30d: 100,
        daily: demoUptimeDays(30, {}, 18),
    },
    {
        id: 44,
        name: 'Legacy admin',
        url: 'http://admin.acme.internal.dev/login',
        host: 'admin.acme.internal.dev',
        method: 'GET',
        interval: 300,
        project: { id: 2, name: 'Website', slug: 'website' },
        state: 'unknown',
        stateChangedAt: uptimeMinutesAgo(60 * 24 * 3),
        enabled: false,
        pausedAt: uptimeMinutesAgo(60 * 24 * 3),
        mutedUntil: null,
        failingRegions: [],
        lastCheckedAt: uptimeMinutesAgo(60 * 24 * 3),
        lastResponseMs: 96,
        lastStatusCode: 200,
        lastError: null,
        tlsExpiresAt: null,
        tlsDaysLeft: null,
        createdAt: uptimeMinutesAgo(60 * 24 * 200),
        uptime30d: 100,
        // Paused three days ago: nobody watched since.
        daily: demoUptimeDays(30).map((bar, index) =>
            index >= 27 ? { ...bar, uptime: null, downSeconds: 0 } : bar,
        ),
    },
];

export const DEMO_UPTIME_DAILY_90: UptimeDailyBar[] = demoUptimeDays(90, {
    0: 99.514,
    9: 99.93,
    22: 97.778,
    47: 99.2,
    61: 98.6,
});

export const DEMO_UPTIME_INCIDENTS: UptimeIncident[] = [
    {
        id: 902,
        startedAt: uptimeMinutesAgo(7),
        endedAt: null,
        durationSeconds: 420,
        cause: 'status',
        regions: ['eu-west', 'us-east'],
        statusCode: 503,
        errorMessage: null,
        logsHref: '#',
    },
    {
        id: 871,
        startedAt: uptimeMinutesAgo(60 * 24 * 9 + 40),
        endedAt: uptimeMinutesAgo(60 * 24 * 9 + 39),
        durationSeconds: 60,
        cause: 'validation',
        regions: ['eu-west', 'us-east', 'ap-southeast'],
        statusCode: 200,
        errorMessage: 'body does not contain "ok"',
        logsHref: '#',
    },
    {
        id: 803,
        startedAt: uptimeMinutesAgo(60 * 24 * 22 + 200),
        endedAt: uptimeMinutesAgo(60 * 24 * 22 + 168),
        durationSeconds: 1920,
        cause: 'transport',
        regions: ['us-east', 'ap-southeast'],
        statusCode: null,
        errorMessage:
            'dial tcp 203.0.113.17:443: i/o timeout (Client.Timeout exceeded while awaiting headers)',
        logsHref: '#',
    },
];

export const DEMO_UPTIME_RESPONSE_TIMES: UptimeResponseTimes = (() => {
    const step = 900;
    const end = Math.floor(DEMO_UPTIME_NOW / 1000 / step) * step;
    const start = end - 95 * step;
    const regions = [
        { region: 'ap-southeast', base: 310, swing: 40 },
        { region: 'eu-west', base: 92, swing: 18 },
        { region: 'us-east', base: 168, swing: 26 },
    ];
    const failing = (region: string, index: number) =>
        (index >= 94 && region !== 'ap-southeast') ||
        (index === 40 && region === 'us-east');

    return {
        interval: step,
        from: new Date(start * 1000).toISOString(),
        to: new Date((end + step) * 1000).toISOString(),
        regions: regions.map(({ region, base, swing }) => ({
            region,
            points: Array.from(
                { length: 96 },
                (_, index): [number, number | null] => [
                    start + index * step,
                    failing(region, index)
                        ? null
                        : Math.round(
                              (base +
                                  swing * Math.sin(index / 6) +
                                  (index >= 60 && index <= 66
                                      ? base * 0.8
                                      : 0)) *
                                  10,
                          ) / 10,
                ],
            ),
            failures: Array.from({ length: 96 }, (_, index) => index)
                .filter((index) => failing(region, index))
                .map((index) => start + index * step),
        })),
        unavailable: false,
    };
})();

export const DEMO_STATUS_PAGE_DOMAINS: StatusPageDomainSettings[] = [
    { target: 'pages.bilis.app', current: null },
    ...(
        [
            { problem: 'not_owned', verifiedAt: null, liveAt: null },
            {
                problem: 'no_certificate',
                verifiedAt: '2026-12-22T10:00:00Z',
                liveAt: null,
            },
            {
                problem: null,
                verifiedAt: '2026-12-22T10:00:00Z',
                liveAt: '2026-12-22T10:02:00Z',
            },
        ] as const
    ).map((state) => ({
        target: 'pages.bilis.app',
        current: {
            host: 'status.acme.dev',
            recordName: '_bilis-status.status.acme.dev',
            recordValue: 'bilis-verify=k3v9x0q2m7t1b5r8w4z6',
            failingSince: null,
            checkedAt: '2026-12-22T10:02:00Z',
            nextCheckAt: '2026-12-22T10:03:00Z',
            ...state,
        },
    })),
];

export const DEMO_AGENT_CHECKS: UptimeAgentCheck[] = [
    {
        projectId: '1',
        projectName: 'Storefront',
        host: 'web-01',
        url: 'http://127.0.0.1:8080/health',
        lastSeen: uptimeMinutesAgo(1),
        ms: 4.2,
        status: 200,
        failing: false,
        error: '',
    },
    {
        projectId: '1',
        projectName: 'Storefront',
        host: 'worker-02',
        url: 'http://localhost:9000/queue/health',
        lastSeen: uptimeMinutesAgo(2),
        ms: 12.8,
        status: null,
        failing: true,
        error: 'dial tcp 127.0.0.1:9000: connect: connection refused',
    },
    {
        projectId: '2',
        projectName: 'Website',
        host: 'cms-01',
        url: 'https://localhost/admin/ping',
        lastSeen: uptimeMinutesAgo(1),
        ms: 38.5,
        status: 502,
        failing: true,
        error: '',
    },
];
