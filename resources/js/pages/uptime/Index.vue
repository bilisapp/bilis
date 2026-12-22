<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed } from 'vue';
import AgentChecksTable from '@/components/AgentChecksTable.vue';
import FactStrip from '@/components/FactStrip.vue';
import PageHeader from '@/components/PageHeader.vue';
import PageSection from '@/components/PageSection.vue';
import StorageBusy from '@/components/StorageBusy.vue';
import SurfaceMessage from '@/components/SurfaceMessage.vue';
import TraceFact from '@/components/TraceFact.vue';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import UptimeCheckRow from '@/components/UptimeCheckRow.vue';
import { UPTIME_ROW_GRID } from '@/lib/uptime';
import { cn } from '@/lib/utils';
import { index as projectsIndex } from '@/routes/projects';
import { index as statusPagesIndex } from '@/routes/status-pages';
import { create as uptimeCreate, index as uptimeIndex } from '@/routes/uptime';
import type {
    Team,
    UptimeAgentChecks,
    UptimeCheckRow as UptimeCheckRowData,
    UptimeCounts,
    UptimeProbes,
    UptimeProjectRef,
} from '@/types';

/**
 * The Uptime list (specs/uptime.md, "UI"): every check, trouble first, with
 * thirty days of bars, then the checks the team's own agents run. State and
 * uptime read the app database; the agent checks are a deferred ClickHouse
 * read.
 */
const props = withDefaults(
    defineProps<{
        checks: UptimeCheckRowData[];
        counts: UptimeCounts;
        probes: UptimeProbes;
        projects: UptimeProjectRef[];
        /** Deferred: the agents' own checks over the last day. */
        agentChecks?: UptimeAgentChecks;
    }>(),
    { agentChecks: undefined },
);

defineOptions({
    layout: (layoutProps: { currentTeam?: Team | null }) => ({
        breadcrumbs: [
            {
                title: 'Uptime',
                href: layoutProps.currentTeam
                    ? uptimeIndex(layoutProps.currentTeam.slug)
                    : '/',
            },
        ],
    }),
});

const page = usePage();

const teamSlug = computed(() => page.props.currentTeam?.slug ?? '');

const hasProjects = computed(() => props.projects.length > 0);

const regionNames = computed(() =>
    props.probes.regions.map((region) => region.region),
);

const silentRegions = computed(() =>
    props.probes.regions
        .filter((region) => region.silent)
        .map((region) => region.region),
);

const reportingRegions = computed(() =>
    props.probes.regions
        .filter((region) => !region.silent)
        .map((region) => region.region),
);
</script>

<template>
    <Head title="Uptime" />

    <div class="flex flex-1 flex-col pb-16">
        <PageHeader title="Uptime">
            <p data-test="uptime-summary">
                <template v-if="checks.length">
                    <span
                        :class="
                            counts.down > 0
                                ? 'font-medium text-severity-error'
                                : 'font-medium text-foreground'
                        "
                        >{{ counts.down }} down</span
                    >
                    · {{ checks.length }}
                    {{ checks.length === 1 ? 'check' : 'checks' }}
                    <template v-if="regionNames.length">
                        from {{ regionNames.length }}
                        {{ regionNames.length === 1 ? 'region' : 'regions' }}
                    </template>
                </template>
                <template v-else>
                    Your endpoints, requested from outside every minute or five
                </template>
            </p>

            <template #actions>
                <Button
                    v-if="checks.length"
                    variant="outline"
                    as-child
                    data-test="uptime-status-pages"
                >
                    <Link :href="statusPagesIndex(teamSlug).url">
                        Status pages
                    </Link>
                </Button>
                <Button v-if="hasProjects" as-child data-test="uptime-create">
                    <Link :href="uptimeCreate(teamSlug).url">
                        <Plus /> New check
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <FactStrip v-if="checks.length" data-test="uptime-counts">
            <TraceFact label="Down" :value="String(counts.down)">
                <span
                    :class="
                        cn(
                            'font-mono tabular-nums',
                            counts.down > 0 &&
                                'font-medium text-severity-error',
                        )
                    "
                    >{{ counts.down }}</span
                >
            </TraceFact>
            <TraceFact label="Degraded" :value="String(counts.degraded)">
                <span
                    :class="
                        cn(
                            'font-mono tabular-nums',
                            counts.degraded > 0 &&
                                'font-medium text-severity-warn',
                        )
                    "
                    >{{ counts.degraded }}</span
                >
            </TraceFact>
            <TraceFact label="Up" :value="String(counts.up)">
                <span class="font-mono tabular-nums">{{ counts.up }}</span>
            </TraceFact>
            <TraceFact
                label="Unknown"
                :value="String(counts.unknown)"
                detail="not judged yet"
            >
                <span class="font-mono tabular-nums">{{ counts.unknown }}</span>
            </TraceFact>
            <TraceFact label="Paused" :value="String(counts.paused)">
                <span class="font-mono tabular-nums">{{ counts.paused }}</span>
            </TraceFact>
        </FactStrip>

        <!-- Where the checks run from, and whether every region is reporting. -->
        <div
            v-if="probes.regions.length === 0"
            class="mx-4 mt-4 rounded-lg border bg-muted/40 px-4 py-3 text-sm md:mx-10"
            role="status"
            data-test="uptime-no-probes"
        >
            <span class="font-medium text-foreground"
                >No probes are configured.</span
            >
            <span class="text-muted-foreground">
                Checks can be saved, but nothing requests them until this Bilis
                has at least one probe region — every check stays Unknown until
                then.
            </span>
        </div>
        <p
            v-else
            class="px-4 pt-4 text-xs text-muted-foreground md:px-10"
            data-test="uptime-probes"
        >
            <template v-if="reportingRegions.length">
                Probing from
                <span class="font-mono text-foreground">{{
                    reportingRegions.join(', ')
                }}</span>
            </template>
            <template v-else>No probe region is reporting</template>
            <template v-if="probes.singleRegion">
                · single region: a check is down when it fails there, so a
                network blip at the probe reads as an outage
            </template>
            <template v-else>
                · down when {{ probes.quorum }} of
                {{ regionNames.length }} regions fail
            </template>
            <template v-if="silentRegions.length">
                ·
                <span
                    class="font-medium text-foreground"
                    data-test="uptime-silent-regions"
                    >{{ silentRegions.join(', ') }}
                    {{ silentRegions.length === 1 ? 'is' : 'are' }} silent</span
                >
            </template>
        </p>

        <!-- No projects: a check belongs to one. -->
        <div
            v-if="!hasProjects"
            class="flex flex-col items-start gap-4 px-4 pt-8 md:px-10"
            data-test="uptime-no-projects"
        >
            <SurfaceMessage title="Create a project first" :inset="false">
                An uptime check belongs to a project, so its incidents sit next
                to that project's logs.
                <Link
                    :href="projectsIndex(teamSlug).url"
                    class="underline underline-offset-4 hover:text-foreground"
                    >Create a project</Link
                >.
            </SurfaceMessage>
        </div>

        <div
            v-else-if="checks.length === 0"
            class="flex flex-col items-start gap-4 px-4 pt-8 md:px-10"
            data-test="uptime-empty"
        >
            <SurfaceMessage title="No uptime checks yet" :inset="false">
                A check requests a URL from outside your network every minute or
                five, from every probe region, and tells your team when it stops
                answering, answers with an error, or fails an assertion — and
                again when it recovers.
            </SurfaceMessage>
            <Button as-child>
                <Link :href="uptimeCreate(teamSlug).url">Create a check</Link>
            </Button>
        </div>

        <PageSection
            v-else
            title="Checks"
            :note="String(checks.length)"
            flush
            class="pt-8"
            data-test="uptime-checks"
        >
            <div class="mt-3 border-t">
                <header
                    :class="
                        cn(
                            UPTIME_ROW_GRID,
                            'border-b column-header px-4 py-2.5 md:px-10',
                        )
                    "
                >
                    <span>State</span>
                    <span>Check</span>
                    <span class="hidden text-right md:block">Response</span>
                    <span class="hidden md:block">Last 30 days</span>
                    <span class="text-right">Uptime</span>
                    <span class="hidden text-right md:block">TLS</span>
                </header>
                <UptimeCheckRow
                    v-for="check in checks"
                    :key="check.id"
                    :check="check"
                    :team-slug="teamSlug"
                />
            </div>
        </PageSection>

        <PageSection
            v-if="hasProjects"
            title="Agent checks"
            description="URLs your own servers request from inside the box, through the Bilis agent. Read-only: nothing judges them and they never alert — the latest result from the last day."
            flush
            data-test="uptime-agent-checks"
        >
            <div
                v-if="!agentChecks"
                class="mt-3 flex flex-col gap-2 px-4 md:px-10"
            >
                <Skeleton v-for="index in 3" :key="index" class="h-8 w-full" />
            </div>
            <StorageBusy
                v-else-if="agentChecks.unavailable"
                store="Metric storage"
                class="mx-4 mt-3 md:mx-10"
            />
            <p
                v-else-if="agentChecks.checks.length === 0"
                class="px-4 pt-3 text-sm text-muted-foreground md:px-10"
                data-test="uptime-agent-checks-empty"
            >
                None reported in the last day. To check a URL from inside a
                server, install the agent with
                <code class="font-mono text-xs text-foreground"
                    >install.sh --check https://…</code
                >.
            </p>
            <template v-else>
                <AgentChecksTable :checks="agentChecks.checks" class="mt-3" />
                <p
                    v-if="agentChecks.truncated"
                    class="px-4 pt-3 text-sm text-muted-foreground md:px-10"
                    data-test="uptime-agent-checks-truncated"
                >
                    Only the first {{ agentChecks.checks.length }} are listed,
                    by host.
                </p>
            </template>
        </PageSection>
    </div>
</template>
