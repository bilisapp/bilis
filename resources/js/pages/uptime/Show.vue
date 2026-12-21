<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { BellOff, Pause, Pencil, Play, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.vue';
import FactStrip from '@/components/FactStrip.vue';
import KeyValueList from '@/components/KeyValueList.vue';
import PageHeader from '@/components/PageHeader.vue';
import PageSection from '@/components/PageSection.vue';
import SegmentedControl from '@/components/SegmentedControl.vue';
import StorageBusy from '@/components/StorageBusy.vue';
import SurfaceMessage from '@/components/SurfaceMessage.vue';
import TraceFact from '@/components/TraceFact.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Skeleton } from '@/components/ui/skeleton';
import UptimeBars from '@/components/UptimeBars.vue';
import UptimeIncidentRow from '@/components/UptimeIncidentRow.vue';
import UptimeResponseChart from '@/components/UptimeResponseChart.vue';
import UptimeStateBadge from '@/components/UptimeStateBadge.vue';
import { formatRelativeTime } from '@/lib/logs';
import {
    causeLabel,
    describeValidation,
    displayState,
    formatInterval,
    formatLocalTime,
    formatResponseMs,
    formatTlsDays,
    formatUptime,
    tlsClass,
    UPTIME_MUTE_OPTIONS,
    UPTIME_STATE_LABEL,
} from '@/lib/uptime';
import { cn } from '@/lib/utils';
import {
    destroy as uptimeDestroy,
    edit as uptimeEdit,
    index as uptimeIndex,
    mute as uptimeMute,
    show as uptimeShow,
    toggle as uptimeToggle,
} from '@/routes/uptime';
import type {
    Team,
    UptimeChartRange,
    UptimeCheckDetail,
    UptimeDailyBar,
    UptimeIncident,
    UptimeLatestRuns,
    UptimeMuteDuration,
    UptimeProbes,
    UptimeResponseTimes,
    UptimeWindow,
} from '@/types';

/**
 * One uptime check (specs/uptime.md, "UI"): where it stands, its uptime over
 * four windows and ninety days, its response time by region, the latest run
 * in each region, and its incidents — each with the project's logs over the
 * same window. The response-time chart is a deferred ClickHouse read; its
 * range switcher reloads only that.
 */
const props = withDefaults(
    defineProps<{
        check: UptimeCheckDetail;
        uptime: Record<UptimeWindow, number | null>;
        daily: UptimeDailyBar[];
        /** The latest ones; `incidentCount` is how many there are in all. */
        incidents: UptimeIncident[];
        incidentCount: number;
        probes: UptimeProbes;
        range: UptimeChartRange;
        ranges: UptimeChartRange[];
        muteDurations: UptimeMuteDuration[];
        /** Deferred: response time per region over `range`. */
        responseTimes?: UptimeResponseTimes;
        /** Deferred: each region's latest run, whatever the chart's range. */
        latestRuns?: UptimeLatestRuns;
    }>(),
    { responseTimes: undefined, latestRuns: undefined },
);

defineOptions({
    layout: (layoutProps: {
        currentTeam?: Team | null;
        check?: UptimeCheckDetail;
    }) => ({
        breadcrumbs: [
            {
                title: 'Uptime',
                href: layoutProps.currentTeam
                    ? uptimeIndex(layoutProps.currentTeam.slug)
                    : '/',
            },
            { title: layoutProps.check?.name ?? 'Check', href: '#' },
        ],
    }),
});

const page = usePage();

const teamSlug = computed(() => page.props.currentTeam?.slug ?? '');

const state = computed(() => displayState(props.check));

const stateDetail = computed(() => {
    if (props.check.mutedUntil) {
        return `muted until ${formatLocalTime(props.check.mutedUntil).local}`;
    }

    if (
        props.check.enabled &&
        props.check.state !== 'up' &&
        props.check.failingRegions.length
    ) {
        return `failing in ${props.check.failingRegions.join(', ')}`;
    }

    return props.check.stateChangedAt
        ? `since ${formatRelativeTime(props.check.stateChangedAt)}`
        : undefined;
});

const lastResponseDetail = computed(() => {
    const parts = [
        props.check.lastStatusCode !== null
            ? `HTTP ${props.check.lastStatusCode}`
            : props.check.lastError,
        props.check.lastCheckedAt
            ? formatRelativeTime(props.check.lastCheckedAt)
            : 'not run yet',
    ].filter((part): part is string => !!part);

    return parts.join(' · ');
});

const WINDOW_LABEL: Record<UptimeWindow, string> = {
    '24h': 'Uptime 24 h',
    '7d': 'Uptime 7 d',
    '30d': 'Uptime 30 d',
    '90d': 'Uptime 90 d',
};

const windows = computed(() => Object.keys(WINDOW_LABEL) as UptimeWindow[]);

const muteOptions = computed(() =>
    UPTIME_MUTE_OPTIONS.filter((option) =>
        props.muteDurations.includes(option.value),
    ),
);

const rangeOptions = computed(() =>
    props.ranges.map((range) => ({ value: range, label: range })),
);

const loadingRange = ref(false);

function changeRange(range: UptimeChartRange) {
    if (range === props.range) {
        return;
    }

    router.get(
        uptimeShow([teamSlug.value, props.check.id], { query: { range } }).url,
        {},
        {
            only: ['responseTimes', 'range'],
            preserveScroll: true,
            preserveState: true,
            replace: true,
            onStart: () => (loadingRange.value = true),
            onFinish: () => (loadingRange.value = false),
        },
    );
}

function mute(until: UptimeMuteDuration | 'off') {
    router.post(
        uptimeMute([teamSlug.value, props.check.id]).url,
        { until },
        { preserveScroll: true },
    );
}

function toggle() {
    router.post(
        uptimeToggle([teamSlug.value, props.check.id]).url,
        {},
        { preserveScroll: true },
    );
}

const deleting = ref(false);
const deleteProcessing = ref(false);

function confirmDelete() {
    router.delete(uptimeDestroy([teamSlug.value, props.check.id]).url, {
        onStart: () => (deleteProcessing.value = true),
        onFinish: () => (deleteProcessing.value = false),
    });
}

/** The latest run per region, in the order the probes are configured. */
const latest = computed(() => props.latestRuns?.regions ?? []);

const incidentNote = computed(() => {
    if (props.incidentCount === 0) {
        return undefined;
    }

    return props.incidentCount > props.incidents.length
        ? `latest ${props.incidents.length} of ${props.incidentCount}`
        : String(props.incidentCount);
});

const request = computed<[string, string][]>(() => {
    const validations = props.check.validations ?? [];

    return [
        ['Method', props.check.method],
        ['URL', props.check.url],
        [
            'Headers',
            props.check.headerNames.length
                ? props.check.headerNames.join(', ')
                : 'None',
        ],
        ['Body', props.check.hasBody ? 'Sent (not shown)' : 'None'],
        [
            'Assertions',
            validations.length
                ? validations.map(describeValidation).join('\n')
                : '2xx or 3xx status',
        ],
        [
            'Redirects',
            props.check.followRedirects ? 'Followed' : 'Not followed',
        ],
        ['Interval', formatInterval(props.check.interval)],
        ['Project', props.check.project.name],
    ];
});
</script>

<template>
    <Head :title="check.name" />

    <div class="flex flex-1 flex-col pb-16">
        <PageHeader :title="check.name">
            <p
                class="truncate font-mono text-xs text-muted-foreground"
                :title="check.url"
                data-test="uptime-show-url"
            >
                {{ check.method }} {{ check.url }}
            </p>

            <template #actions>
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button variant="ghost" data-test="uptime-show-mute">
                            <BellOff class="size-4" aria-hidden="true" />
                            {{ check.mutedUntil ? 'Muted' : 'Mute' }}
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                        <DropdownMenuItem
                            v-for="option in muteOptions"
                            :key="option.value"
                            @select="mute(option.value)"
                            >{{ option.label }}</DropdownMenuItem
                        >
                        <DropdownMenuItem
                            v-if="check.mutedUntil"
                            @select="mute('off')"
                            >Unmute</DropdownMenuItem
                        >
                    </DropdownMenuContent>
                </DropdownMenu>
                <Button
                    variant="ghost"
                    data-test="uptime-show-toggle"
                    @click="toggle"
                >
                    <component
                        :is="check.enabled ? Pause : Play"
                        class="size-4"
                        aria-hidden="true"
                    />
                    {{ check.enabled ? 'Pause' : 'Resume' }}
                </Button>
                <Button variant="outline" as-child>
                    <Link :href="uptimeEdit([teamSlug, check.id]).url">
                        <Pencil class="size-4" aria-hidden="true" />
                        Edit
                    </Link>
                </Button>
                <Button
                    variant="ghost"
                    size="icon"
                    class="text-muted-foreground"
                    aria-label="Delete check"
                    data-test="uptime-show-delete"
                    @click="deleting = true"
                >
                    <Trash2 class="size-4" />
                </Button>
            </template>
        </PageHeader>

        <FactStrip :columns="4">
            <TraceFact
                label="State"
                :value="UPTIME_STATE_LABEL[state]"
                :detail="stateDetail"
            >
                <UptimeStateBadge
                    :state="state"
                    data-test="uptime-show-state"
                />
            </TraceFact>
            <TraceFact
                label="Last response"
                :value="formatResponseMs(check.lastResponseMs)"
                :detail="lastResponseDetail"
                mono
            />
            <TraceFact
                label="Certificate"
                :value="formatTlsDays(check.tlsDaysLeft)"
                :detail="
                    check.tlsExpiresAt
                        ? `expires ${formatLocalTime(check.tlsExpiresAt).local}`
                        : 'no certificate seen'
                "
            >
                <span
                    :class="
                        cn(
                            'font-mono tabular-nums',
                            tlsClass(check.tlsDaysLeft),
                        )
                    "
                    >{{ formatTlsDays(check.tlsDaysLeft) }}</span
                >
            </TraceFact>
            <TraceFact
                label="Interval"
                :value="formatInterval(check.interval)"
                :detail="check.project.name"
            />
            <TraceFact
                v-for="window in windows"
                :key="window"
                :label="WINDOW_LABEL[window]"
                :value="formatUptime(uptime[window])"
                mono
            />
        </FactStrip>

        <div
            v-if="!check.enabled"
            class="mx-4 mt-4 flex items-center justify-between gap-3 rounded-lg border bg-muted/40 px-4 py-3 text-sm md:mx-10"
            role="status"
            data-test="uptime-show-paused"
        >
            <p>
                <span class="font-medium text-foreground"
                    >This check is paused.</span
                >
                <span class="text-muted-foreground">
                    The probes do not request it and nothing is judged until it
                    is resumed.
                </span>
            </p>
            <Button size="sm" variant="outline" @click="toggle">Resume</Button>
        </div>

        <PageSection
            title="Last 90 days"
            :note="formatUptime(uptime['90d'])"
            description="One bar per UTC day. A full day up is grey; a day that lost time takes the warning colour, and the error colour below 99%."
            class="pt-8"
            data-test="uptime-show-bars"
        >
            <div class="mt-4 flex flex-col gap-1.5">
                <UptimeBars :bars="daily" height="2rem" />
                <div
                    class="flex justify-between text-[11px] text-muted-foreground"
                >
                    <span>{{ daily.length }} days ago</span>
                    <span>Today</span>
                </div>
            </div>
        </PageSection>

        <PageSection
            title="Response time"
            description="By probe region. Shaded stretches held a failed run."
            data-test="uptime-show-response"
        >
            <template #aside>
                <SegmentedControl
                    :model-value="range"
                    :options="rangeOptions"
                    aria-label="Chart range"
                    data-test-prefix="uptime-range"
                    @update:model-value="
                        changeRange($event as UptimeChartRange)
                    "
                />
            </template>
            <div
                :class="
                    cn('mt-4 transition-opacity', loadingRange && 'opacity-60')
                "
            >
                <UptimeResponseChart :response-times="responseTimes ?? null" />
            </div>
        </PageSection>

        <PageSection
            title="Latest run per region"
            flush
            data-test="uptime-show-latest"
        >
            <div
                v-if="!latestRuns"
                class="mt-3 flex flex-col gap-2 px-4 md:px-10"
            >
                <Skeleton v-for="index in 2" :key="index" class="h-8 w-full" />
            </div>
            <StorageBusy
                v-else-if="latestRuns.unavailable"
                store="Metric storage"
                class="mx-4 mt-3 md:mx-10"
            />
            <SurfaceMessage
                v-else-if="latest.length === 0"
                class="mx-4 mt-3 md:mx-10"
                :title="`No runs in the last ${latestRuns.days} days`"
            >
                {{
                    probes.regions.length
                        ? 'The probes report each run within a minute or two.'
                        : 'No probe regions are configured, so nothing runs this check.'
                }}
            </SurfaceMessage>
            <div v-else class="mt-3 border-t">
                <div
                    v-for="run in latest"
                    :key="run.region"
                    class="grid grid-cols-[7rem_minmax(0,1fr)_auto] items-center gap-x-5 border-b border-border/70 px-4 py-2.5 md:grid-cols-[9rem_5.5rem_4.5rem_minmax(0,1fr)_7rem] md:px-10"
                    :data-test="`uptime-latest-${run.region}`"
                >
                    <span class="truncate font-mono text-xs text-foreground">{{
                        run.region
                    }}</span>
                    <span
                        class="inline-flex items-center gap-1.5 text-xs font-medium"
                    >
                        <span
                            v-if="!run.up"
                            class="size-1.5 rounded-full bg-severity-error"
                            aria-hidden="true"
                        />
                        <span
                            :class="
                                run.up
                                    ? 'text-muted-foreground'
                                    : 'text-severity-error'
                            "
                            >{{ run.up ? 'Up' : 'Failed' }}</span
                        >
                    </span>
                    <span
                        class="text-right font-mono text-xs text-foreground tabular-nums md:text-left"
                        >{{ run.up ? formatResponseMs(run.ms) : '—' }}</span
                    >
                    <span
                        class="col-span-3 truncate font-mono text-xs text-muted-foreground md:col-span-1"
                        :title="run.error || undefined"
                    >
                        <template v-if="run.status !== null"
                            >HTTP {{ run.status }}</template
                        >
                        <template v-if="!run.up">
                            {{ run.status !== null ? '·' : '' }}
                            {{ causeLabel(run.cause) }}
                            <template v-if="run.error">
                                · {{ run.error }}</template
                            >
                        </template>
                    </span>
                    <time
                        class="hidden text-right text-xs text-muted-foreground tabular-nums md:block"
                        :datetime="run.at"
                        :title="formatLocalTime(run.at).utc"
                        >{{ formatRelativeTime(run.at) }}</time
                    >
                </div>
            </div>
        </PageSection>

        <PageSection
            title="Incidents"
            :note="incidentNote"
            description="Each stretch the check was down, with the project's logs over the same window."
            flush
            data-test="uptime-show-incidents"
        >
            <div v-if="incidents.length" class="mt-3 border-t">
                <header
                    class="hidden items-center gap-x-5 border-b column-header px-4 py-2.5 md:grid md:grid-cols-[9rem_9rem_6rem_minmax(0,1fr)_7rem] md:px-10"
                >
                    <span>Started</span>
                    <span>Ended</span>
                    <span>Duration</span>
                    <span>Cause</span>
                    <span class="sr-only">Logs</span>
                </header>
                <UptimeIncidentRow
                    v-for="incident in incidents"
                    :key="incident.id"
                    :incident="incident"
                />
            </div>
            <SurfaceMessage
                v-else
                class="mx-4 mt-3 md:mx-10"
                title="No incidents"
            >
                Every time this check goes down — and how long for, from where
                and why — is listed here.
            </SurfaceMessage>
        </PageSection>

        <PageSection
            title="Request"
            description="What the probes send. Header values are stored encrypted and never shown."
            data-test="uptime-show-request"
        >
            <div class="mt-3 max-w-3xl">
                <KeyValueList :entries="request" preserve-whitespace />
            </div>
        </PageSection>

        <ConfirmDeleteDialog
            :open="deleting"
            :title="`Delete ${check.name}`"
            :processing="deleteProcessing"
            @update:open="deleting = $event"
            @confirm="confirmDelete"
        >
            The probes stop requesting it on their next poll and its incidents
            are deleted. Its alert history stays.
        </ConfirmDeleteDialog>
    </div>
</template>
