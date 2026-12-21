import type {
    UptimeCause,
    UptimeCheckSummary,
    UptimeDailyBar,
    UptimeDisplayState,
    UptimeMuteDuration,
    UptimeRegionSeries,
    UptimeValidation,
    UptimeValidationType,
} from '@/types';

/**
 * Words and numbers for the Uptime pages (specs/uptime.md, "UI").
 *
 * State is data: down is the severity-error token, degraded severity-warn,
 * and up, unknown and paused stay in the neutral chrome — no new hue.
 */

export const UPTIME_STATE_LABEL: Record<UptimeDisplayState, string> = {
    up: 'Up',
    degraded: 'Degraded',
    down: 'Down',
    unknown: 'Unknown',
    paused: 'Paused',
};

/** What a reader sees: a paused check reads "Paused", whatever its state. */
export function displayState(
    check: Pick<UptimeCheckSummary, 'state' | 'enabled'>,
): UptimeDisplayState {
    return check.enabled ? check.state : 'paused';
}

export const UPTIME_CAUSE_LABEL: Record<UptimeCause, string> = {
    transport: 'No response',
    status: 'Error status',
    validation: 'Failed assertion',
};

/** A cause as a word; an unknown or empty one reads as nothing. */
export function causeLabel(cause: string | null | undefined): string {
    return cause && Object.hasOwn(UPTIME_CAUSE_LABEL, cause)
        ? UPTIME_CAUSE_LABEL[cause as UptimeCause]
        : '';
}

export const UPTIME_VALIDATION_LABEL: Record<UptimeValidationType, string> = {
    contains: 'Body contains',
    not_contains: 'Body does not contain',
    json_path: 'JSON value equals',
    regex: 'Body matches',
    min_size: 'Body at least (bytes)',
    max_size: 'Body at most (bytes)',
};

/** The size assertions take a whole number of bytes. */
export function isSizeValidation(type: UptimeValidationType): boolean {
    return type === 'min_size' || type === 'max_size';
}

/** One assertion as a sentence: `$.status = "ok"`, `body contains "healthy"`. */
export function describeValidation(validation: UptimeValidation): string {
    switch (validation.type) {
        case 'contains':
            return `body contains "${validation.value}"`;
        case 'not_contains':
            return `body does not contain "${validation.value}"`;
        case 'json_path':
            return `${validation.path ?? '$'} = "${validation.value}"`;
        case 'regex':
            return `body matches /${validation.value}/`;
        case 'min_size':
            return `body ≥ ${validation.value} bytes`;
        case 'max_size':
            return `body ≤ ${validation.value} bytes`;
    }
}

export const UPTIME_MUTE_OPTIONS: {
    value: UptimeMuteDuration;
    label: string;
}[] = [
    { value: '1h', label: 'For 1 hour' },
    { value: '1d', label: 'For 1 day' },
    { value: '1w', label: 'For 1 week' },
];

/**
 * An uptime percentage with up to three decimals: `99.982%`, `100%`, `—`.
 *
 * Truncated, never rounded: 99.9995 is not 100%, and a check that was down
 * for a minute must never read as perfect.
 */
export function formatUptime(value: number | null | undefined): string {
    if (value === null || value === undefined || !Number.isFinite(value)) {
        return '—';
    }

    if (value >= 100) {
        return '100%';
    }

    const truncated = Math.floor(Math.max(0, value) * 1000 + 1e-6) / 1000;
    const text = truncated.toFixed(3).replace(/\.?0+$/, '');

    return `${text}%`;
}

/**
 * A span of seconds as a person says it: `45 s`, `4 min`, `2 h 5 min`,
 * `3 d 4 h`. Two units at most; the smaller is dropped when it is zero.
 */
export function formatDuration(seconds: number): string {
    const total = Math.max(0, Math.floor(seconds));

    if (total < 60) {
        return `${total} s`;
    }

    if (total < 3600) {
        return `${Math.floor(total / 60)} min`;
    }

    if (total < 86_400) {
        const hours = Math.floor(total / 3600);
        const minutes = Math.floor((total % 3600) / 60);

        return minutes > 0 ? `${hours} h ${minutes} min` : `${hours} h`;
    }

    const days = Math.floor(total / 86_400);
    const hours = Math.floor((total % 86_400) / 3600);

    return hours > 0 ? `${days} d ${hours} h` : `${days} d`;
}

/** A check's interval: `Every minute`, `Every 5 minutes`. */
export function formatInterval(seconds: number): string {
    if (seconds === 60) {
        return 'Every minute';
    }

    return seconds % 60 === 0
        ? `Every ${seconds / 60} minutes`
        : `Every ${seconds} seconds`;
}

/** A response time: `182 ms`, `1.24 s`, `—`. */
export function formatResponseMs(ms: number | null | undefined): string {
    if (ms === null || ms === undefined || !Number.isFinite(ms)) {
        return '—';
    }

    return ms < 1000 ? `${Math.round(ms)} ms` : `${(ms / 1000).toFixed(2)} s`;
}

/**
 * How a day's bar reads. `ok` is a full day up, `warn` lost a little
 * (above 99%), `error` lost more; `none` is a day nobody watched.
 */
export type UptimeBarLevel = 'none' | 'ok' | 'warn' | 'error';

/** Below this a day's bar takes the error colour rather than the warning one. */
export const UPTIME_BAR_ERROR_BELOW = 99;

export function uptimeBarLevel(
    bar: Pick<UptimeDailyBar, 'uptime' | 'downSeconds'>,
): UptimeBarLevel {
    if (bar.uptime === null) {
        return 'none';
    }

    if (bar.uptime >= 100 && bar.downSeconds === 0) {
        return 'ok';
    }

    return bar.uptime < UPTIME_BAR_ERROR_BELOW ? 'error' : 'warn';
}

/** A bar's fill: neutral when nothing happened, severity when something did. */
export const UPTIME_BAR_CLASS: Record<UptimeBarLevel, string> = {
    none: 'bg-muted',
    ok: 'bg-muted-foreground/45',
    warn: 'bg-severity-warn',
    error: 'bg-severity-error',
};

/** A bar's tooltip: `Dec 14 · 99.86% · down 2 min`. */
export function describeBar(bar: UptimeDailyBar): string {
    const [year, month, day] = bar.date.split('-').map(Number);
    const date = new Date(Date.UTC(year, (month ?? 1) - 1, day ?? 1));
    const label = Number.isNaN(date.getTime())
        ? bar.date
        : date.toLocaleDateString(undefined, {
              month: 'short',
              day: 'numeric',
              timeZone: 'UTC',
          });

    if (bar.uptime === null) {
        return `${label} · no data`;
    }

    return bar.downSeconds > 0
        ? `${label} · ${formatUptime(bar.uptime)} · down ${formatDuration(bar.downSeconds)}`
        : `${label} · ${formatUptime(bar.uptime)}`;
}

/**
 * A strip of bars in one sentence, for a reader who cannot see it or hover
 * it: every day that lost time by name, uptime and downtime, and how many
 * nobody watched. The remaining days were up throughout.
 */
export function describeBars(bars: UptimeDailyBar[]): string {
    const troubled = bars.filter((bar) =>
        ['warn', 'error'].includes(uptimeBarLevel(bar)),
    );
    const unwatched = bars.filter((bar) => bar.uptime === null).length;
    const days = (count: number) => `${count} ${count === 1 ? 'day' : 'days'}`;

    return [
        `Daily uptime over ${days(bars.length)}: ${
            troubled.length === 0
                ? 'no downtime'
                : `${days(troubled.length)} with downtime`
        }`,
        ...troubled.map(describeBar),
        ...(unwatched > 0 ? [`${days(unwatched)} without data`] : []),
    ].join('; ');
}

/** Distinct chart intervals in which any region had a failed run. */
export function countFailedIntervals(
    regions: Pick<UptimeRegionSeries, 'failures'>[],
): number {
    return new Set(regions.flatMap((region) => region.failures)).size;
}

/** When a certificate's remaining days start to warn, and to alarm. */
export const TLS_WARN_DAYS = 14;
export const TLS_ERROR_DAYS = 3;

/** The colour a certificate's remaining days take; neutral when far off. */
export function tlsClass(days: number | null | undefined): string {
    if (days === null || days === undefined) {
        return 'text-muted-foreground';
    }

    if (days <= TLS_ERROR_DAYS) {
        return 'text-severity-error';
    }

    return days <= TLS_WARN_DAYS
        ? 'text-severity-warn'
        : 'text-muted-foreground';
}

/** `41 d`, `1 d`, `today`, `expired`, `—` for plain http. */
export function formatTlsDays(days: number | null | undefined): string {
    if (days === null || days === undefined) {
        return '—';
    }

    if (days < 0) {
        return 'expired';
    }

    return days === 0 ? 'today' : `${days} d`;
}

/** A local date and time, with the UTC instant for a `title`. */
export function formatLocalTime(iso: string): { local: string; utc: string } {
    const date = new Date(iso);

    if (Number.isNaN(date.getTime())) {
        return { local: iso, utc: iso };
    }

    return {
        local: date.toLocaleString(undefined, {
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        }),
        utc: `${date.toISOString().replace('T', ' ').slice(0, 16)} UTC`,
    };
}

/**
 * The check list's columns, shared by its header and `UptimeCheckRow` so the
 * two cannot drift: state, check, last response, 30 days, uptime, TLS. On a
 * phone only state, check and uptime remain.
 */
export const UPTIME_ROW_GRID =
    'grid grid-cols-[5.5rem_minmax(0,1fr)_4.5rem] items-center gap-x-5 md:grid-cols-[5.5rem_minmax(0,1fr)_4.5rem_minmax(8rem,14rem)_5rem_3.5rem]';
