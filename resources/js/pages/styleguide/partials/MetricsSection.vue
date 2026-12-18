<script setup lang="ts">
import { computed, ref } from 'vue';
import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.vue';
import DashboardCardPicker from '@/components/DashboardCardPicker.vue';
import DashboardCardTile from '@/components/DashboardCardTile.vue';
import DashboardNameDialog from '@/components/DashboardNameDialog.vue';
import HostsTable from '@/components/HostsTable.vue';
import MetricCardDialog from '@/components/MetricCardDialog.vue';
import MetricChart from '@/components/MetricChart.vue';
import MetricsLiveToggle from '@/components/MetricsLiveToggle.vue';
import MetricsTabs from '@/components/MetricsTabs.vue';
import MetricsToolbar from '@/components/MetricsToolbar.vue';
import { Button } from '@/components/ui/button';
import {
    DEMO_HOST_CPU,
    DEMO_HOSTS,
    DEMO_METRIC_ATTRIBUTES,
    DEMO_METRIC_CATALOG,
    DEMO_METRIC_DISTRIBUTION,
    DEMO_METRIC_DISTRIBUTION_GROUPED,
    DEMO_METRIC_EMPTY,
    DEMO_METRIC_RATE,
    DEMO_METRIC_SUMMARY,
    DEMO_METRIC_UNAVAILABLE,
    DEMO_METRIC_VALUE,
} from '@/pages/styleguide/data';
import type {
    DashboardCard,
    DashboardOption,
    LogRangePreset,
    MetricAggregation,
    MetricLibraryCard,
    MetricSeriesKind,
} from '@/types';
import DemoBlock from './DemoBlock.vue';

const demoProjects = [
    { name: 'Checkout', slug: 'checkout' },
    { name: 'Orders', slug: 'orders' },
];

/*
 * The toolbar demo is wired to local state, so every control can be driven
 * here exactly as it would drive the query string on the real page.
 */
const demoProject = ref<string | null>(null);
const demoMetric = ref<string | null>('process.memory.usage');
const demoService = ref<string | null>('checkout-api');
const demoWhere = ref<Record<string, string>>({ 'http.route': '/checkout' });
const demoGroupBy = ref<string | null>('http.request.method');
const demoAgg = ref<MetricAggregation>('avg');
const demoRange = ref<LogRangePreset>('1h');
const demoLive = ref(false);
const demoHost = ref<string | null>('vps-8d4cfe56');

/** The dashboard demos: the picker's ticks and the tiles' places are live. */
const demoDashboards: DashboardOption[] = [
    { id: 1, name: 'Checkout health', cards: 2 },
    { id: 2, name: 'On-call', cards: 5 },
];
const demoLibrary = ref<MetricLibraryCard[]>([
    {
        id: 11,
        name: 'Checkout memory',
        metric: 'process.memory.usage',
        project: 'checkout',
        service: 'checkout-api',
        where: {},
        groupBy: null,
        agg: 'avg',
        dashboardIds: [1, 2],
    },
    {
        id: 12,
        name: 'Requests by route',
        metric: 'http.server.requests',
        project: 'checkout',
        service: null,
        where: {},
        groupBy: 'http.route',
        agg: 'avg',
        dashboardIds: [1],
    },
]);
const demoCard = ref<DashboardCard>({ ...demoLibrary.value[0], width: 'half' });
const demoDialog = ref<'card' | 'name' | 'picker' | 'delete' | null>(null);

function demoToggleCard(id: number, on: boolean) {
    demoLibrary.value = demoLibrary.value.map((card) =>
        card.id === id
            ? {
                  ...card,
                  dashboardIds: on
                      ? [...new Set([...card.dashboardIds, 1])]
                      : card.dashboardIds.filter(
                            (dashboard) => dashboard !== 1,
                        ),
              }
            : card,
    );
}

const demoTabQuery = () => ({ project: 'checkout' });

/** The kind follows the picked metric, so the Combine control appears for a level. */
const demoKind = computed<MetricSeriesKind | null>(() => {
    const entry = DEMO_METRIC_CATALOG.metrics.find(
        (metric) => metric.name === demoMetric.value,
    );

    if (!entry) {
        return null;
    }

    if (entry.type === 'gauge' || (entry.type === 'sum' && !entry.monotonic)) {
        return 'value';
    }

    if (entry.type === 'sum') {
        return 'rate';
    }

    return entry.type === 'summary' ? 'summary' : 'distribution';
});

const demoCanReset = computed(
    () =>
        demoProject.value !== null ||
        demoMetric.value !== null ||
        demoService.value !== null ||
        demoGroupBy.value !== null ||
        Object.keys(demoWhere.value).length > 0 ||
        demoAgg.value !== 'avg' ||
        demoRange.value !== '1h',
);

function resetDemo() {
    demoProject.value = null;
    demoMetric.value = null;
    demoService.value = null;
    demoWhere.value = {};
    demoGroupBy.value = null;
    demoAgg.value = 'avg';
    demoRange.value = '1h';
}
</script>

<template>
    <div class="space-y-6">
        <DemoBlock
            title="MetricsTabs"
            description="the metrics page's three views — Hosts, every machine and a fixed set of charts for one; the Explorer, one metric with every control; and Dashboards, the team's saved charts — joined like the trace tabs. Only the window and the project travel between them; a host or a metric belongs to its own tab. The query is built when a tab is followed, so a relative window still ends now."
        >
            <MetricsTabs team-slug="acme" :query="demoTabQuery" />
        </DemoBlock>

        <DemoBlock
            title="HostsTable"
            description="one row per host.name the host-metrics receiver reported, with how it is doing now — the window's last fifteen minutes. CPU, memory and the fullest filesystem (its mount beside it) are meters on the magnitude ramp at fixed thresholds — half, three quarters, nine tenths — so 93 % disk reads the same on every visit; size, not meaning. A host that went quiet keeps its row with dashes and its last-seen in full weight: that is the finding. Click a row to chart it."
        >
            <HostsTable
                :hosts="DEMO_HOSTS"
                :selected="demoHost"
                @select="demoHost = $event"
            />
        </DemoBlock>

        <DemoBlock
            title="HostsTable — states"
            description="loading (the deferred list), storage too busy to answer, and a window in which no host reported."
        >
            <div class="flex flex-col gap-4">
                <HostsTable :selected="null" />
                <HostsTable
                    :hosts="{ hosts: [], unavailable: true }"
                    :selected="null"
                />
                <HostsTable
                    :hosts="{ hosts: [], unavailable: false }"
                    :selected="null"
                />
            </div>
        </DemoBlock>

        <DemoBlock
            title="MetricChart — curated, with a title"
            description="how the Hosts tab draws a chart: a reader's name (CPU) with the exporter's metric name kept beside it, a ratio rescaled to percent, and a link that opens the same query in the explorer with every control."
        >
            <MetricChart
                :series="DEMO_HOST_CPU"
                metric="system.cpu.utilization"
                title="CPU"
                explorer-href="#metrics"
                height="14rem"
            />
        </DemoBlock>

        <DemoBlock
            title="MetricsToolbar"
            description="the explorer's controls, and every one of them is a query-string parameter so a chart is a link. The metric picker groups the catalog by type — gauges, sums, then the distributions — with the unit beside each name; a metric the URL names that has gone quiet stays pickable under its own heading. Service is a datalist drawn from the services that reported the chosen metric. Group by and the Where filters offer the selected metric's own attribute keys, with each key's common values as suggestions; at most five filters, one value per key, each a removable chip. Combine (avg/min/max/sum) is only offered for a level — a rate is always summed and a distribution is read at a percentile, so for those it would change nothing. Switching metric drops the filters, because http.route means nothing on process.memory.usage. Live, at the end, re-reads the same relative window as new points arrive and is disabled for a custom range."
        >
            <MetricsToolbar
                :projects="demoProjects"
                :project="demoProject"
                :catalog="DEMO_METRIC_CATALOG"
                :metric="demoMetric"
                :service="demoService"
                :attributes="DEMO_METRIC_ATTRIBUTES"
                :where="demoWhere"
                :group-by="demoGroupBy"
                :agg="demoAgg"
                :kind="demoKind"
                :range="demoRange"
                :can-reset="demoCanReset"
                :live="demoLive"
                :live-available="demoRange !== 'custom'"
                @update:live="demoLive = $event"
                @update:project="demoProject = $event"
                @update:metric="demoMetric = $event"
                @update:service="demoService = $event"
                @update:where="demoWhere = $event"
                @update:group-by="demoGroupBy = $event"
                @update:agg="demoAgg = $event"
                @update:range="demoRange = $event"
                @reset="resetDemo"
            />
        </DemoBlock>

        <DemoBlock
            title="MetricsLiveToggle"
            description="Live on the metric pages: the charts re-read the same relative window every half bucket (30 s to 5 min), never faster than agents export. The dot pings while on and brightens while a refresh is in flight. A custom window ends in the past, so there is nothing to follow and the switch is disabled with the reason in its title."
        >
            <div class="flex flex-wrap items-center gap-3">
                <MetricsLiveToggle
                    :live="demoLive"
                    @update:live="demoLive = $event"
                />
                <MetricsLiveToggle :live="true" :refreshing="true" />
                <MetricsLiveToggle :live="false" :available="false" />
            </div>
        </DemoBlock>

        <DemoBlock
            title="MetricsToolbar — loading"
            description="before the deferred catalog lands the picker is disabled and says what it is waiting for, and the controls that depend on a metric (group by, combine, the where filters) appear once there is one."
        >
            <MetricsToolbar
                :projects="demoProjects"
                :project="null"
                :metric="null"
                :service="null"
                :where="{}"
                :group-by="null"
                agg="avg"
                range="1h"
                :can-reset="false"
                :live-available="true"
            />
        </DemoBlock>

        <DemoBlock
            title="MetricChart — level"
            description="a gauge or an up-down counter, combined by the toolbar's aggregation: here process.memory.usage in bytes, so the axis prints 1024-based sizes. Two scrapes never arrived and the line breaks there rather than bridging the gap — a line interpolated across a dead exporter reads as a healthy one. Every line spends the chart palette, cycled over five slots; nothing else on the chart is coloured."
        >
            <MetricChart
                :series="DEMO_METRIC_VALUE"
                metric="process.memory.usage"
                height="14rem"
            />
        </DemoBlock>

        <DemoBlock
            title="MetricChart — rate, grouped"
            description="a cumulative counter drawn as its increase per second, split by http.route. A {request} unit is a count, so the ticks are bare and the noun moves to the axis title (requests/s). Only the ten largest groups are drawn; the note says how many were left off rather than letting the legend imply it is complete."
        >
            <MetricChart
                :series="DEMO_METRIC_RATE"
                metric="http.server.requests"
                height="14rem"
            />
        </DemoBlock>

        <DemoBlock
            title="MetricChart — distribution"
            description="percentiles computed from histogram buckets, in the metric's unit — http.server.request.duration in seconds, printed through the same duration formatter the trace views use so 210 ms reads the same everywhere. Ungrouped, every stat is its own line and the legend switches them."
        >
            <MetricChart
                :series="DEMO_METRIC_DISTRIBUTION"
                metric="http.server.request.duration"
                height="14rem"
            />
        </DemoBlock>

        <DemoBlock
            title="MetricChart — distribution, grouped"
            description="the same histogram split by route. Three percentiles for each of ten groups would be thirty lines, so the reader picks one — p95 by default — and gets one line per group. The toggle narrows what is drawn, not what is fetched: every stat is already in the response, so switching is instant."
        >
            <MetricChart
                :series="DEMO_METRIC_DISTRIBUTION_GROUPED"
                metric="http.server.request.duration"
                height="14rem"
            />
        </DemoBlock>

        <DemoBlock
            title="MetricChart — summary"
            description="a summary's quantiles were computed by each client and cannot be merged exactly, so they are averaged across series and the chart says it is approximate. The dropped-series note covers series past the read limit, or with histogram bounds that could not be merged."
        >
            <MetricChart
                :series="DEMO_METRIC_SUMMARY"
                metric="rpc.server.duration"
                height="14rem"
            />
        </DemoBlock>

        <DemoBlock
            title="MetricChart — states"
            description="the designed non-chart states, in page order: no metric picked yet, the deferred series still loading (a pulsing skeleton at the chart's height), storage too busy to answer, and a metric that reported nothing in this window."
        >
            <div class="grid gap-4 lg:grid-cols-2">
                <MetricChart :metric="null" height="8rem" />
                <MetricChart metric="http.server.requests" height="8rem" />
                <MetricChart
                    :series="DEMO_METRIC_UNAVAILABLE"
                    metric="http.server.requests"
                    height="8rem"
                />
                <MetricChart
                    :series="DEMO_METRIC_EMPTY"
                    metric="http.server.request.duration"
                    height="8rem"
                />
            </div>
        </DemoBlock>

        <DemoBlock
            title="DashboardCardTile"
            description="a saved card on a dashboard: the titled MetricChart plus a menu. Edit chart and Name and dashboards change the card everywhere it is shown; moving, resizing and removing only touch this dashboard. Full width spans both columns."
        >
            <div class="grid gap-10 lg:grid-cols-2">
                <DashboardCardTile
                    :card="demoCard"
                    :series="DEMO_METRIC_VALUE"
                    edit-href="/styleguide"
                    explorer-href="/styleguide"
                    first
                    @resize="demoCard = { ...demoCard, width: $event }"
                    @rename="demoDialog = 'card'"
                />
                <DashboardCardTile
                    :card="{ ...demoLibrary[1], width: 'half' }"
                    edit-href="/styleguide"
                    explorer-href="/styleguide"
                    last
                />
            </div>
        </DemoBlock>

        <DemoBlock
            title="Dashboard dialogs"
            description="MetricCardDialog saves a chart and ticks the dashboards it goes on, with room to name a new one. DashboardCardPicker is the same mapping from the other side: the team's cards, ticked when they are on this dashboard, saved as they are ticked. DashboardNameDialog names one. ConfirmDeleteDialog is for things cheap to make again; deleting data asks for the name instead."
        >
            <div class="flex flex-wrap gap-2">
                <Button variant="outline" @click="demoDialog = 'card'">
                    MetricCardDialog
                </Button>
                <Button variant="outline" @click="demoDialog = 'picker'">
                    DashboardCardPicker
                </Button>
                <Button variant="outline" @click="demoDialog = 'name'">
                    DashboardNameDialog
                </Button>
                <Button variant="outline" @click="demoDialog = 'delete'">
                    ConfirmDeleteDialog
                </Button>
            </div>
            <MetricCardDialog
                :open="demoDialog === 'card'"
                team-slug="acme"
                :dashboards="demoDashboards"
                :query="demoLibrary[0]"
                :card="demoLibrary[0]"
                @update:open="demoDialog = null"
            />
            <DashboardCardPicker
                :open="demoDialog === 'picker'"
                :dashboard-id="1"
                :cards="demoLibrary"
                :max="20"
                explorer-href="/styleguide"
                @toggle="demoToggleCard"
                @update:open="demoDialog = null"
            />
            <DashboardNameDialog
                :open="demoDialog === 'name'"
                team-slug="acme"
                @update:open="demoDialog = null"
            />
            <ConfirmDeleteDialog
                :open="demoDialog === 'delete'"
                title="Delete card"
                @confirm="demoDialog = null"
                @update:open="demoDialog = null"
            >
                This deletes "Checkout memory" and takes it off every dashboard.
                The metric's data is not touched.
            </ConfirmDeleteDialog>
        </DemoBlock>
    </div>
</template>
