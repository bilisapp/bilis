/**
 * The Uptime pages' props, as `UptimeController` sends them
 * (specs/uptime.md, "UI").
 */

/** What the evaluator concluded. A paused check is `unknown` with `enabled: false`. */
export type UptimeState = 'up' | 'degraded' | 'down' | 'unknown';

/** The state a reader sees: a paused check reads "Paused", not "Unknown". */
export type UptimeDisplayState = UptimeState | 'paused';

/** Why an incident started: no answer, an error status, or a failed assertion. */
export type UptimeCause = 'transport' | 'status' | 'validation';

export type UptimeValidationType =
    | 'contains'
    | 'not_contains'
    | 'json_path'
    | 'regex'
    | 'min_size'
    | 'max_size';

/** One assertion on the response, in the probe's vocabulary. */
export type UptimeValidation = {
    type: UptimeValidationType;
    value: string;
    /** `json_path` only: `$.status`, `$.items[0].id`. */
    path?: string;
};

export type UptimeProjectRef = {
    id: number;
    name: string;
    slug: string;
};

/** One check, as a row and as the head of its page. */
export type UptimeCheckSummary = {
    id: number;
    name: string;
    url: string;
    host: string;
    method: string;
    /** Seconds between runs. */
    interval: number;
    project: UptimeProjectRef;
    state: UptimeState;
    stateChangedAt: string | null;
    enabled: boolean;
    pausedAt: string | null;
    /** Only while the mute is still in force. */
    mutedUntil: string | null;
    failingRegions: string[];
    lastCheckedAt: string | null;
    lastResponseMs: number | null;
    lastStatusCode: number | null;
    lastError: string | null;
    tlsExpiresAt: string | null;
    /** Whole days until the certificate expires; negative once it has. */
    tlsDaysLeft: number | null;
    createdAt: string | null;
};

/** One UTC day of uptime. `uptime` is null for a day nobody watched. */
export type UptimeDailyBar = {
    /** `YYYY-MM-DD`. */
    date: string;
    uptime: number | null;
    downSeconds: number;
};

/** A row of the check list. */
export type UptimeCheckRow = UptimeCheckSummary & {
    uptime30d: number | null;
    daily: UptimeDailyBar[];
};

export type UptimeCounts = {
    up: number;
    degraded: number;
    down: number;
    unknown: number;
    paused: number;
};

export type UptimeProbe = {
    name: string;
    lastSeen: string | null;
};

export type UptimeProbeRegion = {
    region: string;
    probes: UptimeProbe[];
    /** No probe in the region has reported lately. */
    silent: boolean;
};

export type UptimeProbes = {
    regions: UptimeProbeRegion[];
    /** Regions that must fail before a check is down. */
    quorum: number;
    singleRegion: boolean;
};

/** A check a team's own agent runs (`install.sh --check`); read-only. */
export type UptimeAgentCheck = {
    projectId: string;
    projectName: string;
    host: string;
    url: string;
    lastSeen: string;
    ms: number | null;
    status: number | null;
    failing: boolean;
    error: string;
};

/** Deferred on the list. */
export type UptimeAgentChecks = {
    checks: UptimeAgentCheck[];
    /** There are more than the list shows. */
    truncated: boolean;
    unavailable: boolean;
};

/** The check page's own head: the summary plus what the request carries. */
export type UptimeCheckDetail = UptimeCheckSummary & {
    /** Values are never sent to the browser. */
    headerNames: string[];
    hasBody: boolean;
    validations: UptimeValidation[] | null;
    followRedirects: boolean;
};

export type UptimeWindow = '24h' | '7d' | '30d' | '90d';

export type UptimeChartRange = '1h' | '24h' | '7d' | '30d';

export type UptimeMuteDuration = '1h' | '1d' | '1w';

export type UptimeIncident = {
    id: number;
    startedAt: string;
    /** Null while it is ongoing. */
    endedAt: string | null;
    durationSeconds: number;
    cause: UptimeCause;
    regions: string[] | null;
    statusCode: number | null;
    errorMessage: string | null;
    /** The project's logs over the incident, five minutes either side. */
    logsHref: string;
};

/** One region's response time: `[bucketStartUnix, ms | null]`. */
export type UptimeRegionSeries = {
    region: string;
    points: [number, number | null][];
    /** Bucket starts (unix seconds) that held at least one failed run. */
    failures: number[];
};

/** A region's latest run. `cause` is empty when it was up. */
export type UptimeRegionRun = {
    region: string;
    at: string;
    up: boolean;
    cause: UptimeCause | '';
    status: number | null;
    error: string;
    ms: number;
};

/** Deferred on the check page. */
export type UptimeResponseTimes = {
    /** Bucket width in seconds. */
    interval: number;
    from: string;
    to: string;
    regions: UptimeRegionSeries[];
    unavailable: boolean;
};

/** Deferred on the check page, independent of the chart's range. */
export type UptimeLatestRuns = {
    /** How many days back a latest run was looked for. */
    days: number;
    regions: UptimeRegionRun[];
    unavailable: boolean;
};

/** The editor's `check` prop on an edit; null on create. */
export type UptimeCheckEditing = {
    id: number;
    projectId: number;
    name: string;
    url: string;
    method: string;
    headerNames: string[];
    body: string;
    validations: UptimeValidation[] | null;
    interval: number;
    followRedirects: boolean;
};

export type UptimeEditorOptions = {
    projects: UptimeProjectRef[];
    methods: string[];
    intervals: number[];
    validationTypes: UptimeValidationType[];
};

/** What the editor posts (`SaveUptimeCheckRequest`). */
export type UptimeCheckForm = {
    project_id: number | null;
    name: string;
    url: string;
    method: string;
    /** On an edit, a blank value keeps the value stored under that name. */
    headers: { name: string; value: string }[];
    body: string;
    validations: { type: UptimeValidationType; value: string; path: string }[];
    interval: number;
    follow_redirects: boolean;
};

/** The count beside "Uptime" in the rail: checks down now. */
export type UptimeBadgeCounts = {
    down: number;
};
