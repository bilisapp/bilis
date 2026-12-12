<script setup lang="ts">
import { Head, router, useHttp, usePage, usePoll } from '@inertiajs/vue3';
import { RotateCcw, Undo2 } from '@lucide/vue';
import { useClipboard } from '@vueuse/core';
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import AlertError from '@/components/AlertError.vue';
import GetStartedPanel from '@/components/GetStartedPanel.vue';
import KeyHint from '@/components/KeyHint.vue';
import LogEntryRow from '@/components/LogEntryRow.vue';
import LogsHistogram from '@/components/LogsHistogram.vue';
import LogsSeverityFilter from '@/components/LogsSeverityFilter.vue';
import LogsShortcutsDialog from '@/components/LogsShortcutsDialog.vue';
import LogsToolbar from '@/components/LogsToolbar.vue';
import PageHeader from '@/components/PageHeader.vue';
import TracePanel from '@/components/TracePanel.vue';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import { Spinner } from '@/components/ui/spinner';
import { useLogAttributes } from '@/composables/useLogAttributes';
import { useLogKeyboard } from '@/composables/useLogKeyboard';
import { useTailStatus } from '@/composables/useTailStatus';
import { useTailTabBadge } from '@/composables/useTailTabBadge';
import {
    appendTerm,
    parseLogQuery,
    queryFromFilters,
    queryLevels,
    queryServiceLabel,
    querySingleService,
    withLevels,
    withService,
} from '@/lib/logQuery';
import { autofixTargetFor, formatLogEntry } from '@/lib/logRow';
import {
    DEFAULT_RANGE_PRESET,
    formatDayHeading,
    localDayKey,
    presetForRange,
    RANGE_PRESETS,
    SEVERITY_DOT_CLASS,
    timeZoneNotice,
} from '@/lib/logs';
import { cn } from '@/lib/utils';
import {
    index as logsIndex,
    older as logsOlder,
    tail as logsTail,
} from '@/routes/logs';
import { index as metricsIndex } from '@/routes/metrics';
import { index as tracesIndex, panel as tracePanel } from '@/routes/traces';
import type {
    LogAutofixState,
    LogEntry,
    LogFilters,
    LogHistogram,
    LogOnboarding,
    LogProject,
    LogRangePreset,
    LogResult,
    SeverityLevel,
    Team,
    TracePanelResult,
} from '@/types';

const props = defineProps<{
    onboarding: LogOnboarding;
    projects: LogProject[];
    filters: LogFilters;
    severityLevels: SeverityLevel[];
    /** Deferred: the service names seen for the projects in scope. */
    services?: string[];
    logs?: LogResult;
    histogram?: LogHistogram;
    /** Which of the team's services have a codebase behind them. */
    autofix: LogAutofixState;
}>();

defineOptions({
    layout: (layoutProps: { currentTeam?: Team | null }) => ({
        breadcrumbs: [
            {
                title: 'Logs',
                href: layoutProps.currentTeam
                    ? logsIndex(layoutProps.currentTeam.slug)
                    : '/',
            },
        ],
    }),
});

const page = usePage();

const teamSlug = computed(() => page.props.currentTeam?.slug ?? '');

/**
 * Which clock the page is showing, said once.
 *
 * Per row it would be noise; here it is the one line that makes every
 * timestamp below unambiguous — and points at the hover that carries UTC.
 */
const timeZone = timeZoneNotice();

/**
 * Onboarding is a fact about the team, not about the current window: it is
 * only ever shown when there are no projects, or when not one line has ever
 * been received. An empty filtered window stays an empty window.
 */
const onboarding = computed(() => props.onboarding.stage !== 'ready');

/**
 * While the reader is waiting for their first line, keep asking for it — the
 * page should flip to the stream on its own rather than needing a reload.
 */
const { start: startOnboardingPoll, stop: stopOnboardingPoll } = usePoll(
    10_000,
    { only: ['onboarding', 'logs', 'histogram'] },
    { autoStart: false },
);

/**
 * The one milestone in this product: a project that has never received a line
 * receives its first. It happens once and never again, so it gets marked.
 */
const firstLineLanded = ref(false);

let firstLineTimer: ReturnType<typeof setTimeout> | null = null;

watch(
    () => props.onboarding.stage,
    (stage, previous) => {
        if (stage === 'no-logs') {
            startOnboardingPoll();

            return;
        }

        stopOnboardingPoll();

        if (previous === 'no-logs' && stage === 'ready') {
            firstLineLanded.value = true;

            firstLineTimer = setTimeout(() => {
                firstLineLanded.value = false;
                firstLineTimer = null;
            }, 12_000);
        }
    },
    { immediate: true },
);

const project = ref<string | null>(props.filters.project);
/** The query on screen: the one the rows and the chart answer. */
const query = ref(queryFromFilters(props.filters));
/** The query in the field, which nothing has been asked of yet. */
const draft = ref(query.value);
const from = ref(props.filters.from);
const to = ref(props.filters.to);
const range = ref<LogRangePreset>(
    presetForRange(props.filters.from, props.filters.to),
);

watch(
    () => props.filters,
    (filters) => {
        project.value = filters.project;

        const answered = queryFromFilters(filters);

        // What is being typed survives a reload of the query it started from.
        if (answered !== query.value) {
            query.value = answered;
            draft.value = answered;
        }

        from.value = filters.from;
        to.value = filters.to;
        range.value = presetForRange(filters.from, filters.to);
        tailRows.value = [];
        olderRows.value = [];
        olderCursor.value = null;
    },
);

const terms = computed(() => parseLogQuery(query.value).terms);

/** What the chart's legend has pressed: the levels the query keeps. */
const severity = computed(() => queryLevels(terms.value));

/**
 * The window that should be sent to the server for the active preset.
 */
const resolvedWindow = (): { from: string; to: string } => {
    const preset = RANGE_PRESETS.find((item) => item.value === range.value);

    if (!preset) {
        return { from: from.value, to: to.value };
    }

    const now = new Date();

    return {
        from: new Date(now.getTime() - preset.minutes * 60_000).toISOString(),
        to: now.toISOString(),
    };
};

const filterQuery = (window: {
    from: string;
    to: string;
}): Record<string, string> => {
    const parameters: Record<string, string> = {
        from: window.from,
        to: window.to,
    };

    if (project.value) {
        parameters.project = project.value;
    }

    if (query.value) {
        parameters.query = query.value;
    }

    return parameters;
};

/** A question is on its way; Run says so. */
const running = ref(false);

const applyFilters = () => {
    const window = resolvedWindow();

    router.get(logsIndex(teamSlug.value).url, filterQuery(window), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onStart: () => {
            running.value = true;
        },
        onFinish: () => {
            running.value = false;
        },
    });
};

/**
 * Everything a step back has to restore.
 */
type FilterSnapshot = {
    project: string | null;
    query: string;
    from: string;
    to: string;
    range: LogRangePreset;
};

/**
 * How many steps back the viewer remembers. Deep enough to walk out of a
 * wrong turn, shallow enough that the array never becomes a memory concern.
 */
const HISTORY_LIMIT = 50;

/**
 * Filter history is deliberately local and deliberately not the browser's.
 *
 * Every filter change is a `replace: true` visit — that is what keeps the
 * browser's own back button pointed at the page the reader arrived from,
 * rather than burying it under fifty query strings. This stack is the undo
 * that replacing the entry takes away.
 */
const history = ref<FilterSnapshot[]>([]);

const currentSnapshot = (): FilterSnapshot => ({
    project: project.value,
    query: query.value,
    from: from.value,
    to: to.value,
    range: range.value,
});

const sameSnapshot = (a: FilterSnapshot, b: FilterSnapshot): boolean =>
    a.project === b.project &&
    a.query === b.query &&
    a.from === b.from &&
    a.to === b.to &&
    a.range === b.range;

/**
 * Record the state a change is about to leave behind.
 *
 * Called before the mutation, never after, and only by the handlers that go
 * on to hit the server — a step that changed nothing the reader can see is a
 * step back that appears to do nothing.
 */
const pushHistory = () => {
    const snapshot = currentSnapshot();
    const previous = history.value[history.value.length - 1];

    if (previous && sameSnapshot(previous, snapshot)) {
        return;
    }

    history.value = [...history.value, snapshot].slice(-HISTORY_LIMIT);
};

const applySnapshot = (snapshot: FilterSnapshot) => {
    project.value = snapshot.project;
    query.value = snapshot.query;
    draft.value = snapshot.query;
    from.value = snapshot.from;
    to.value = snapshot.to;
    range.value = snapshot.range;

    applyFilters();
};

const canStepBack = computed(() => history.value.length > 0);

/**
 * Undo the last filter change. A preset window is re-resolved against now on
 * the way back, so stepping into "last hour" means the last hour, not the
 * hour it meant when you left it.
 */
const stepBack = () => {
    const previous = history.value[history.value.length - 1];

    if (!previous) {
        return;
    }

    history.value = history.value.slice(0, -1);

    applySnapshot(previous);
};

const isDefaultFilters = computed(
    () =>
        project.value === null &&
        query.value === '' &&
        draft.value === '' &&
        range.value === DEFAULT_RANGE_PRESET,
);

/**
 * Back to the state the page opens on. Recorded like any other change, so a
 * reset is itself undoable.
 */
const resetFilters = () => {
    if (isDefaultFilters.value) {
        return;
    }

    pushHistory();

    project.value = null;
    query.value = '';
    draft.value = '';
    range.value = DEFAULT_RANGE_PRESET;

    applyFilters();
};

/*
 * The handlers below leave early when handed the value they already hold: a
 * step back that changes nothing the reader can see would look broken.
 */

const onRange = (value: LogRangePreset) => {
    if (value === range.value) {
        return;
    }

    // Choosing "Custom range" only opens the two date fields; the window has
    // not moved yet, so there is nothing to step back to.
    if (value !== 'custom') {
        pushHistory();
    }

    range.value = value;

    if (value !== 'custom') {
        applyFilters();
    }
};

const onWindow = (window: { from: string; to: string }) => {
    if (window.from === from.value && window.to === to.value) {
        return;
    }

    pushHistory();

    from.value = window.from;
    to.value = window.to;
    applyFilters();
};

const onProject = (value: string | null) => {
    if (value === project.value) {
        return;
    }

    pushHistory();

    project.value = value;
    applyFilters();
};

/**
 * Ask the given query.
 *
 * Asking the same one again is not a no-op: a preset window is re-resolved
 * against now, so Run is also the refresh.
 */
const runQuery = (text: string) => {
    const next = text.trim();

    draft.value = next;

    if (parseLogQuery(next).error) {
        refusedDraft.value = next;

        return;
    }

    if (next !== query.value) {
        pushHistory();
        query.value = next;
    }

    applyFilters();
};

/** The draft Run refused, so its error shows until the text is changed. */
const refusedDraft = ref<string | null>(null);

const showQueryError = computed(
    () => draft.value === refusedDraft.value || draft.value === query.value,
);

/**
 * The text a chip, the legend or a row's attribute edits: what is in the field
 * when it parses, so an unrun edit is kept; otherwise the query on screen. A
 * draft that does not parse is replaced, because its terms past the error
 * cannot be told apart, so there is nothing to edit in place.
 */
const editableQuery = () =>
    parseLogQuery(draft.value).error ? query.value : draft.value;

const onService = (value: string | null) =>
    runQuery(withService(editableQuery(), value));

const onSeverity = (levels: SeverityLevel[]) =>
    runQuery(withLevels(editableQuery(), levels));

const onAttributeFilter = (term: string) =>
    runQuery(appendTerm(editableQuery(), term));

const {
    keys: attributeKeys,
    values: attributeValues,
    loadKeys,
    loadValues,
} = useLogAttributes(() => ({
    teamSlug: teamSlug.value,
    project: project.value,
    from: from.value,
    to: to.value,
}));

/** The window and scope on screen, as the other signals' pages read them. */
const siblingQuery = computed(() => {
    const service = querySingleService(terms.value);

    return {
        from: from.value,
        to: to.value,
        ...(project.value ? { project: project.value } : {}),
        ...(service ? { service } : {}),
    };
});

const expandedKey = ref<string | null>(null);
const liveTail = ref(false);

/**
 * The sidebar mark and the browser tab both report on tailing, so the state is
 * shared rather than local to this page.
 */
const { tailing: tailingStatus, noteUnseen } = useTailStatus();

useTailTabBadge();

watch(liveTail, (enabled) => {
    tailingStatus.value = enabled;
});
const tailRows = ref<LogEntry[]>([]);

/**
 * The pages read backwards from the first one, in the order they were asked
 * for. They are kept here rather than in the Inertia prop because reading
 * further back must not re-render the page: an Inertia visit would replace the
 * stream and take the reader's scroll position with it.
 */
const olderRows = ref<LogEntry[]>([]);

/**
 * Where the *next* older page starts. Null until one has been loaded, at which
 * point it supersedes the cursor the server sent with the first page.
 */
const olderCursor = ref<string | null>(null);

const scrolledDown = ref(false);

const entryKey = (entry: LogEntry, index: number) =>
    `${entry.timestamp}|${entry.spanId}|${index}`;

/**
 * Rows that arrived in the most recent tail poll, so they can announce
 * themselves once and then settle into the stream.
 */
const freshKeys = ref<Set<string>>(new Set());

let freshTimer: ReturnType<typeof setTimeout> | null = null;

const freshId = (entry: LogEntry) => `${entry.timestamp}|${entry.spanId}`;

const markFresh = (entries: LogEntry[]) => {
    freshKeys.value = new Set(entries.map(freshId));

    if (freshTimer !== null) {
        clearTimeout(freshTimer);
    }

    freshTimer = setTimeout(() => {
        freshKeys.value = new Set();
        freshTimer = null;
    }, 1_500);
};

const rows = computed<LogEntry[]>(() => [
    ...tailRows.value,
    ...(props.logs?.rows ?? []),
    ...olderRows.value,
]);

const unavailable = computed(() => props.logs?.unavailable === true);

const tailPaused = computed(
    () => expandedKey.value !== null || scrolledDown.value,
);

const tailRequest = useHttp<{ after: string }, LogResult>({ after: '' });

const newestTimestamp = () => rows.value[0]?.timestamp ?? props.filters.to;

const fetchTail = async () => {
    if (!liveTail.value || tailPaused.value || tailRequest.processing) {
        return;
    }

    tailRequest.after = newestTimestamp();

    try {
        const result = await tailRequest.get(
            logsTail(teamSlug.value, {
                query: filterQuery({ from: from.value, to: to.value }),
            }).url,
        );

        if (result?.rows?.length) {
            tailRows.value = [...result.rows, ...tailRows.value].slice(0, 500);
            markFresh(result.rows);

            if (document.visibilityState === 'hidden') {
                noteUnseen(result.rows);
            }
        }
    } catch {
        liveTail.value = false;
    }
};

/**
 * Where the stream continues once the reader reaches the end of what is loaded.
 * The locally tracked cursor wins as soon as one older page has been read.
 */
const nextCursor = computed(
    () => olderCursor.value ?? props.logs?.nextCursor ?? null,
);

/*
 * The trace preview beside the stream.
 *
 * State lives here rather than in the row because the panel outlives any one
 * row: clicking another line swaps what it shows without closing it, and a row
 * that owned the panel could not do that.
 */
const panelTraceId = ref<string | null>(null);
const panelResult = ref<TracePanelResult | null>(null);
const panelFailed = ref(false);

/**
 * The trace the newest request was for.
 *
 * Three quick clicks fire three requests that can land in any order, and the
 * slowest one is not necessarily the oldest. Every response is checked against
 * this before it is allowed to write, so a stale answer is dropped rather than
 * overwriting the trace the reader is actually looking at.
 */
let panelRequestFor: string | null = null;

const openTracePanel = async (traceId: string, timestamp: string) => {
    // Re-clicking the open trace is a no-op, not a refetch.
    if (panelTraceId.value === traceId) {
        return;
    }

    panelTraceId.value = traceId;
    panelResult.value = null;
    panelFailed.value = false;
    panelRequestFor = traceId;

    try {
        const response = await fetch(
            tracePanel(
                { current_team: teamSlug.value, trace: traceId },
                // The row's own timestamp bounds the span query to minutes. The
                // server treats it as a hint and re-resolves if it finds nothing.
                { query: { ts: timestamp } },
            ).url,
            { headers: { Accept: 'application/json' } },
        );

        if (panelRequestFor !== traceId) {
            return;
        }

        if (!response.ok) {
            panelFailed.value = true;

            return;
        }

        panelResult.value = (await response.json()) as TracePanelResult;
    } catch {
        if (panelRequestFor === traceId) {
            panelFailed.value = true;
        }
    }
};

const closeTracePanel = () => {
    panelTraceId.value = null;
    panelResult.value = null;
    panelFailed.value = false;
    panelRequestFor = null;
};

/** The row that asked, so the panel can be opened from the entry itself. */
const onRowTrace = (entry: LogEntry) => {
    void openTracePanel(entry.traceId, entry.timestamp);
};

const olderRequest = useHttp<{ cursor: string }, LogResult>({ cursor: '' });

/**
 * Read one more page backwards and append it in place.
 *
 * Deliberately not an Inertia visit: the older page is added to the stream the
 * reader is already looking at, so the scroll position, the expanded row and
 * the tail buffer all survive.
 */
const loadOlder = async () => {
    const cursor = nextCursor.value;

    if (cursor === null || olderRequest.processing) {
        return;
    }

    olderRequest.cursor = cursor;

    try {
        const result = await olderRequest.get(
            logsOlder(teamSlug.value, {
                query: filterQuery({ from: from.value, to: to.value }),
            }).url,
        );

        if (result?.rows?.length) {
            olderRows.value = [...olderRows.value, ...result.rows];
        }

        olderCursor.value = result?.nextCursor ?? null;
    } catch {
        // The cursor is left where it was, so the button is still a retry.
    }
};

let tailTimer: ReturnType<typeof setInterval> | null = null;

const stopTail = () => {
    if (tailTimer !== null) {
        clearInterval(tailTimer);
        tailTimer = null;
    }

    if (freshTimer !== null) {
        clearTimeout(freshTimer);
        freshTimer = null;
    }
};

const stopFirstLineTimer = () => {
    if (firstLineTimer !== null) {
        clearTimeout(firstLineTimer);
        firstLineTimer = null;
    }
};

watch(liveTail, (enabled) => {
    stopTail();

    if (enabled) {
        void fetchTail();
        tailTimer = setInterval(() => void fetchTail(), 2000);
    }
});

watch(expandedKey, (value) => {
    if (value !== null) {
        return;
    }

    void fetchTail();
});

onBeforeUnmount(() => {
    stopTail();
    stopFirstLineTimer();
    tailingStatus.value = false;
});

const onScroll = (event: Event) => {
    scrolledDown.value = (event.target as HTMLElement).scrollTop > 32;
};

const toggleExpanded = (key: string) => {
    expandedKey.value = expandedKey.value === key ? null : key;
};

const shortcutsOpen = ref(false);

const { copy: copyToClipboard } = useClipboard({
    // navigator.clipboard needs a secure context; self-hosted installs often
    // run plain http, so fall back to the legacy execCommand path there.
    legacy: true,
});

/**
 * Put one line on the clipboard, as UTC plain text.
 *
 * The row's own copy button says so with a check mark in place, so the toast
 * is only raised for the keyboard route, where nothing else would confirm it.
 */
const copyEntry = (entry: LogEntry) => {
    copyToClipboard(formatLogEntry(entry));
    toast.success('Line copied.');
};

/**
 * Which codebase, if any, would fix the error on a given line.
 *
 * Read off the map the server sent rather than asked per row: the answer is a
 * settings fact about the project and the line's service, and the row needs it
 * the moment a pointer touches it.
 */
const autofixTarget = (entry: LogEntry) =>
    autofixTargetFor(entry, props.autofix);

/**
 * `less`-style keys over the stream. Every one of them has a pointer
 * equivalent; this is a faster route, never the only one.
 */
const { cursor, reset: resetCursor } = useLogKeyboard({
    count: () => rows.value.length,
    toggle: (index) => {
        const entry = rows.value[index];

        if (entry) {
            toggleExpanded(entryKey(entry, index));
        }
    },
    collapse: () => {
        // Escape closes the most recently opened thing, so the trace panel goes
        // before the expanded row — it is the one the reader just opened.
        if (panelTraceId.value !== null) {
            closeTracePanel();

            return true;
        }

        if (expandedKey.value === null) {
            return false;
        }

        expandedKey.value = null;

        return true;
    },
    focusSearch: () => {
        const field = document.querySelector<HTMLInputElement>(
            "[data-test='logs-search']",
        );

        field?.focus();
        field?.select();
    },
    openShortcuts: () => {
        shortcutsOpen.value = true;
    },
    copy: (index) => {
        const entry = rows.value[index];

        if (entry) {
            copyEntry(entry);
        }
    },
});

// A new result set invalidates the row the cursor was holding.
watch(() => props.filters, resetCursor);

/**
 * Keep the cursor row on screen when it moves off the top or bottom edge.
 */
watch(cursor, (index) => {
    if (index === null) {
        return;
    }

    void nextTick(() => {
        document
            .querySelector(`[data-log-index='${index}']`)
            ?.scrollIntoView({ block: 'nearest' });
    });
});

/**
 * Clicking a histogram bar narrows the viewer to that bucket.
 */
const onZoom = (window: { from: string; to: string }) => {
    range.value = 'custom';
    onWindow(window);
};

/**
 * The recovery offered by the empty state: jump to the widest preset.
 */
const onWiden = () => onRange('7d');

const activeFilterCount = computed(
    () =>
        (project.value ? 1 : 0) +
        // A query that could not be read is still something to clear.
        (terms.value.length || (query.value === '' ? 0 : 1)),
);

/** The scope the stream covers, printed above the title. */
const scopeTrail = computed(() => [
    props.projects.find((item) => item.slug === project.value)?.name ??
        'All projects',
    queryServiceLabel(query.value) ?? 'All services',
]);

const windowLabel = computed(() =>
    range.value === 'custom'
        ? 'in the chosen window'
        : `in the ${(
              RANGE_PRESETS.find((preset) => preset.value === range.value)
                  ?.label ?? 'window'
          ).toLowerCase()}`,
);

/** Errors and fatals in the window, read off the histogram's own counts. */
const brokenCount = computed(() =>
    (props.histogram?.buckets ?? []).reduce(
        (sum, bucket) =>
            sum + (bucket.counts.error ?? 0) + (bucket.counts.fatal ?? 0),
        0,
    ),
);

/**
 * Where a day starts in the stream: the date is said once, as a divider,
 * rather than on every row.
 */
const dayStarts = computed(() => {
    const starts = new Map<number, { label: string; date: string }>();
    let previous = '';

    rows.value.forEach((entry, index) => {
        const day = localDayKey(entry.timestamp);

        if (day !== previous) {
            starts.set(index, formatDayHeading(entry.timestamp));
            previous = day;
        }
    });

    return starts;
});
</script>

<template>
    <Head title="Logs" />

    <LogsShortcutsDialog v-model:open="shortcutsOpen" />

    <div class="flex min-h-0 flex-1 flex-col">
        <PageHeader title="Logs" :eyebrow="scopeTrail">
            <p data-test="logs-summary">
                <template v-if="histogram && !histogram.unavailable">
                    <span class="font-medium text-foreground"
                        >{{ histogram.total.toLocaleString() }}
                        {{ histogram.total === 1 ? 'line' : 'lines' }}</span
                    >
                    {{ windowLabel }}
                    <template v-if="brokenCount > 0">
                        ·
                        <span class="font-medium text-severity-error"
                            >{{ brokenCount.toLocaleString() }}
                            {{ brokenCount === 1 ? 'error' : 'errors' }}</span
                        >
                    </template>
                </template>
                <template v-else>Every line your services sent</template>
            </p>

            <template v-if="!onboarding" #actions>
                <Button
                    type="button"
                    variant="ghost"
                    class="text-muted-foreground"
                    data-test="logs-step-back"
                    :disabled="!canStepBack"
                    @click="stepBack"
                >
                    <Undo2 class="size-4" />
                    Step back
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    class="text-muted-foreground"
                    data-test="logs-reset"
                    :disabled="isDefaultFilters"
                    @click="resetFilters"
                >
                    <RotateCcw class="size-4" />
                    Reset
                </Button>
            </template>
        </PageHeader>

        <div v-if="onboarding" class="px-4 pb-8 md:px-10">
            <GetStartedPanel
                :stage="props.onboarding.stage"
                :projects="projects"
                :team-slug="teamSlug"
            />
        </div>

        <template v-else>
            <div class="flex flex-col gap-5 px-4 pb-5 md:px-10">
                <LogsToolbar
                    v-model:query="draft"
                    v-model:live-tail="liveTail"
                    :projects="projects"
                    :services="services"
                    :attribute-keys="attributeKeys"
                    :attribute-values="attributeValues"
                    :project="project"
                    :show-query-error="showQueryError"
                    :range="range"
                    :from="from"
                    :to="to"
                    :running="running"
                    :traces-href="
                        tracesIndex(teamSlug, { query: siblingQuery }).url
                    "
                    :metrics-href="
                        metricsIndex(teamSlug, { query: siblingQuery }).url
                    "
                    @run="runQuery(draft)"
                    @need-keys="loadKeys"
                    @need-values="loadValues"
                    @update:project="onProject"
                    @update:service="onService"
                    @update:range="onRange"
                    @update:window="onWindow"
                />

                <AlertError
                    v-if="unavailable"
                    title="ClickHouse is thinking"
                    :errors="[
                        'It could not answer this query in time. Narrow the window, or try again in a moment — nothing was lost.',
                    ]"
                />

                <LogsHistogram
                    :histogram="histogram"
                    :severity="severity"
                    @zoom="onZoom"
                >
                    <template #legend>
                        <LogsSeverityFilter
                            :severity="severity"
                            @update:severity="onSeverity"
                        />
                    </template>
                </LogsHistogram>
            </div>

            <!--
              The stream and the trace preview are siblings, not layers. The
              panel narrows the stream instead of covering it, which is what
              lets a reader keep clicking rows while it is open.
            -->
            <div class="flex min-h-0 flex-1 border-t">
                <div
                    class="flex min-h-0 min-w-0 flex-1 flex-col"
                    data-test="logs-list"
                >
                    <header
                        class="flex shrink-0 items-center gap-5 border-b column-header py-2.5 pr-4 pl-4 md:pr-10 md:pl-10"
                    >
                        <span class="w-[6.25rem] shrink-0">Time</span>
                        <span class="w-11 shrink-0">Level</span>
                        <span class="hidden w-32 shrink-0 sm:block"
                            >Service</span
                        >
                        <span class="flex-1">Message</span>

                        <span
                            v-if="firstLineLanded"
                            class="inline-flex animate-in items-center gap-1.5 tracking-normal text-severity-info normal-case duration-500 fade-in slide-in-from-left-2 motion-reduce:animate-none"
                            data-test="logs-first-line"
                        >
                            <span class="size-1.5 rounded-full bg-current" />
                            First line received. The pipe works.
                        </span>

                        <span
                            v-if="liveTail && tailPaused"
                            class="inline-flex items-center gap-1.5 rounded-full bg-severity-warn/10 px-2 py-0.5 tracking-normal text-severity-warn normal-case"
                            data-test="logs-tail-paused"
                        >
                            <span class="size-1.5 rounded-full bg-current" />
                            Tail paused while you read
                        </span>
                        <span
                            v-else-if="liveTail"
                            class="inline-flex items-center gap-1.5 tracking-normal text-severity-info normal-case"
                            data-test="logs-tail-live"
                        >
                            <span class="relative flex size-1.5">
                                <span
                                    class="absolute inline-flex size-1.5 animate-ping rounded-full bg-current opacity-60 motion-reduce:hidden"
                                />
                                <span
                                    class="relative inline-flex size-1.5 rounded-full bg-current"
                                />
                            </span>
                            Tailing
                        </span>
                    </header>

                    <div
                        class="scrollbar-stream min-h-0 flex-1 overflow-auto"
                        @scroll="onScroll"
                    >
                        <!--
                          The skeleton mirrors the real row: time, level,
                          service, body. A row-shaped wait reads as "logs are
                          coming" rather than "a box is loading".
                        -->
                        <div v-if="!logs" data-test="logs-skeleton">
                            <div
                                v-for="index in 14"
                                :key="index"
                                class="flex items-center gap-5 border-b border-b-border/60 px-4 py-2 md:px-10"
                            >
                                <Skeleton class="h-3 w-[6.25rem] shrink-0" />
                                <Skeleton class="h-3 w-11 shrink-0" />
                                <Skeleton class="h-3 w-32 shrink-0" />
                                <Skeleton
                                    class="h-3 flex-1"
                                    :style="{
                                        maxWidth: `${40 + ((index * 37) % 55)}%`,
                                    }"
                                />
                            </div>
                        </div>

                        <div
                            v-else-if="rows.length === 0 && unavailable"
                            class="flex h-full flex-col items-center justify-center gap-2 px-6 py-16 text-center"
                            data-test="logs-unreachable"
                        >
                            <p class="text-sm font-semibold">
                                No lines to show while storage is busy
                            </p>
                            <p
                                class="max-w-sm text-sm text-balance text-muted-foreground"
                            >
                                This is not an empty window — the query never
                                ran. The lines are still in ClickHouse.
                            </p>
                        </div>

                        <div
                            v-else-if="filters.queryError"
                            class="flex h-full flex-col items-center justify-center gap-2 px-6 py-16 text-center"
                            data-test="logs-query-unreadable"
                        >
                            <p class="text-sm font-semibold">
                                This query could not be read
                            </p>
                            <p
                                class="max-w-sm text-sm text-balance text-muted-foreground"
                            >
                                {{ filters.queryError }} Nothing was searched.
                            </p>
                        </div>

                        <div
                            v-else-if="rows.length === 0"
                            class="flex h-full flex-col items-center justify-center gap-4 px-6 py-16 text-center"
                            data-test="logs-empty"
                        >
                            <!--
                              The severity ramp, drawn flat: the shape the
                              stream would have if it had anything to show.
                            -->
                            <div
                                class="flex w-40 items-end gap-1.5"
                                aria-hidden="true"
                            >
                                <span
                                    v-for="level in severityLevels"
                                    :key="level"
                                    :class="
                                        cn(
                                            'h-0.5 flex-1 rounded-full opacity-40',
                                            SEVERITY_DOT_CLASS[level],
                                        )
                                    "
                                />
                            </div>

                            <div class="space-y-1">
                                <p class="text-sm font-semibold">
                                    Nothing landed in this window
                                </p>
                                <p
                                    class="max-w-sm text-sm text-balance text-muted-foreground"
                                >
                                    <template v-if="activeFilterCount > 0">
                                        {{ activeFilterCount }}
                                        {{
                                            activeFilterCount === 1
                                                ? 'filter is'
                                                : 'filters are'
                                        }}
                                        active. Widen the window or clear a
                                        filter to see more.
                                    </template>
                                    <template v-else>
                                        Point an OTLP exporter at this project's
                                        ingest endpoint and its lines will show
                                        up here.
                                    </template>
                                </p>
                            </div>

                            <Button
                                v-if="range !== '7d'"
                                type="button"
                                variant="outline"
                                size="sm"
                                data-test="logs-widen"
                                @click="onWiden"
                            >
                                Search the last 7 days
                            </Button>
                        </div>

                        <template v-else>
                            <template
                                v-for="(entry, index) in rows"
                                :key="entryKey(entry, index)"
                            >
                                <div
                                    v-if="dayStarts.has(index)"
                                    class="flex items-center gap-2.5 px-4 pt-3 pb-2 text-xs text-muted-foreground md:px-10"
                                    data-test="logs-day"
                                >
                                    <span class="font-medium text-foreground">{{
                                        dayStarts.get(index)?.label
                                    }}</span>
                                    <span v-if="dayStarts.get(index)?.date">{{
                                        dayStarts.get(index)?.date
                                    }}</span>
                                    <span
                                        class="h-px flex-1 bg-border/70"
                                        aria-hidden="true"
                                    />
                                </div>
                                <LogEntryRow
                                    :entry="entry"
                                    :data-log-index="index"
                                    :expanded="
                                        expandedKey === entryKey(entry, index)
                                    "
                                    :fresh="freshKeys.has(freshId(entry))"
                                    :cursor="cursor === index"
                                    :team-slug="teamSlug"
                                    :autofix="autofixTarget(entry)"
                                    :credentials="autofix.credentials"
                                    @toggle="
                                        toggleExpanded(entryKey(entry, index))
                                    "
                                    filterable
                                    @trace="onRowTrace(entry)"
                                    @filter="onAttributeFilter"
                                />
                            </template>

                            <div v-if="nextCursor" class="p-3 text-center">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    data-test="logs-load-older"
                                    :disabled="olderRequest.processing"
                                    @click="loadOlder"
                                >
                                    <Spinner
                                        v-if="olderRequest.processing"
                                        class="size-4"
                                    />
                                    {{
                                        olderRequest.processing
                                            ? 'Loading older logs…'
                                            : 'Load older logs'
                                    }}
                                </Button>
                            </div>
                        </template>
                    </div>

                    <footer
                        class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t px-4 py-2.5 text-xs text-muted-foreground md:px-10"
                    >
                        <p>
                            <template v-if="logs">
                                <span class="text-foreground tabular-nums">{{
                                    rows.length.toLocaleString()
                                }}</span>
                                {{ rows.length === 1 ? 'line' : 'lines' }}
                                loaded · newest first
                                <template v-if="activeFilterCount > 0">
                                    · {{ activeFilterCount }}
                                    {{
                                        activeFilterCount === 1
                                            ? 'filter'
                                            : 'filters'
                                    }}
                                    active
                                </template>
                            </template>
                            <template v-else>Loading lines…</template>
                            <span
                                class="hidden lg:inline"
                                data-test="logs-timezone"
                            >
                                · {{ timeZone }}</span
                            >
                        </p>
                        <div class="hidden items-center gap-3.5 sm:flex">
                            <KeyHint :keys="['j', 'k']" label="move" />
                            <KeyHint :keys="['↵']" label="expand" />
                            <button
                                type="button"
                                class="rounded transition-colors hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                                data-test="logs-shortcuts-open"
                                @click="shortcutsOpen = true"
                            >
                                <KeyHint :keys="['?']" label="all keys" />
                            </button>
                        </div>
                    </footer>
                </div>

                <TracePanel
                    v-if="panelTraceId"
                    :trace-id="panelTraceId"
                    :team-slug="teamSlug"
                    :result="panelResult"
                    :failed="panelFailed"
                    class="border-l"
                    @close="closeTracePanel"
                />
            </div>
        </template>
    </div>
</template>
