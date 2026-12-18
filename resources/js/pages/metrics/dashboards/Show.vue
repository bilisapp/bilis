<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { MoreHorizontal, Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.vue';
import DashboardCardPicker from '@/components/DashboardCardPicker.vue';
import DashboardCardTile from '@/components/DashboardCardTile.vue';
import DashboardNameDialog from '@/components/DashboardNameDialog.vue';
import FilterSelect from '@/components/FilterSelect.vue';
import MetricCardDialog from '@/components/MetricCardDialog.vue';
import MetricsLiveToggle from '@/components/MetricsLiveToggle.vue';
import MetricsTabs from '@/components/MetricsTabs.vue';
import PageHeader from '@/components/PageHeader.vue';
import SurfaceMessage from '@/components/SurfaceMessage.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useMetricsLive } from '@/composables/useMetricsLive';
import { presetForRange, RANGE_PRESETS } from '@/lib/logs';
import { cardExplorerQuery, metricScopeQuery, movedCard } from '@/lib/metrics';
import { index as metricsIndex } from '@/routes/metrics';
import {
    destroy as destroyDashboard,
    index as dashboardsIndex,
    show as dashboardShow,
} from '@/routes/metrics/dashboards';
import { put, remove, reorder } from '@/routes/metrics/dashboards/cards';
import type {
    DashboardCard,
    DashboardCardWidth,
    DashboardOption,
    MetricFilters,
    MetricLibraryCard,
    MetricSeriesResult,
    Team,
} from '@/types';

const props = defineProps<{
    filters: MetricFilters;
    dashboard: { id: number; name: string };
    /** This dashboard's cards, in order. */
    cards: DashboardCard[];
    /** Every card of the team, for the picker. */
    library: MetricLibraryCard[];
    dashboards: DashboardOption[];
    maxCards: number;
    /** Series by `card{id}`; each arrives with its own deferred group. */
    charts?: Record<string, MetricSeriesResult>;
}>();

defineOptions({
    layout: (layoutProps: {
        currentTeam?: Team | null;
        dashboard: { id: number; name: string };
    }) => ({
        breadcrumbs: [
            {
                title: 'Dashboards',
                href: layoutProps.currentTeam
                    ? dashboardsIndex(layoutProps.currentTeam.slug)
                    : '/',
            },
            {
                title: layoutProps.dashboard.name,
                href: layoutProps.currentTeam
                    ? dashboardShow([
                          layoutProps.currentTeam.slug,
                          layoutProps.dashboard.id,
                      ])
                    : '/',
            },
        ],
    }),
});

/** What a change to the mapping reloads: never the charts already drawn. */
const MAPPING_PROPS = ['cards', 'library', 'dashboards'];

const page = usePage();

const teamSlug = computed(() => page.props.currentTeam?.slug ?? '');

const range = computed(() =>
    presetForRange(props.filters.from, props.filters.to),
);

const sharedQuery = () => metricScopeQuery(props.filters, range.value);

const pageUrl = computed(
    () => dashboardShow([teamSlug.value, props.dashboard.id]).url,
);

const seriesOf = (id: number) => props.charts?.[`card${id}`];

const { live, refreshing } = useMetricsLive({
    available: () => range.value !== 'custom' && props.cards.length > 0,
    intervalSeconds: () =>
        props.cards
            .map((card) => seriesOf(card.id)?.intervalSeconds)
            .find((seconds) => seconds !== undefined) ?? 60,
    refresh: (options) =>
        router.get(pageUrl.value, sharedQuery(), {
            ...options,
            only: ['filters', 'charts'],
        }),
});

const rangeOptions = computed(() => [
    ...RANGE_PRESETS.map(({ value, label }) => ({ value, label })),
    ...(range.value === 'custom'
        ? [{ value: 'custom', label: 'Custom range' }]
        : []),
]);

function pickRange(value: string | null) {
    const preset = RANGE_PRESETS.find((option) => option.value === value);

    if (!preset || value === range.value) {
        return;
    }

    router.get(pageUrl.value, metricScopeQuery(props.filters, preset.value), {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });
}

const busy = ref(false);

/** Options every mapping request shares. */
const mappingVisit = (extra: string[] = []) => ({
    preserveScroll: true,
    preserveState: true,
    only: [...MAPPING_PROPS, ...extra],
    onStart: () => {
        busy.value = true;
    },
    onFinish: () => {
        busy.value = false;
    },
});

const pair = (cardId: number): [string, number, number] => [
    teamSlug.value,
    props.dashboard.id,
    cardId,
];

/** A card just added needs its chart; the others keep theirs. */
function toggleCard(cardId: number, on: boolean) {
    if (on) {
        router.put(
            put(pair(cardId)).url,
            {},
            mappingVisit([`charts.card${cardId}`]),
        );
    } else {
        router.delete(remove(pair(cardId)).url, mappingVisit());
    }
}

function resize(cardId: number, width: DashboardCardWidth) {
    router.put(put(pair(cardId)).url, { width }, mappingVisit());
}

function move(cardId: number, step: -1 | 1) {
    router.put(
        reorder([teamSlug.value, props.dashboard.id]).url,
        {
            card_ids: movedCard(
                props.cards.map((card) => card.id),
                cardId,
                step,
            ),
        },
        mappingVisit(),
    );
}

const explorerHref = (card: DashboardCard, edit = false) =>
    metricsIndex(teamSlug.value, {
        query: cardExplorerQuery(card, props.filters, range.value, edit),
    }).url;

const newCardHref = computed(
    () => metricsIndex(teamSlug.value, { query: sharedQuery() }).url,
);

const picking = ref(false);
const renaming = ref(false);
const deleting = ref(false);
const deletePending = ref(false);

const editingId = ref<number | null>(null);
const editOpen = ref(false);

const editing = computed(
    () => props.library.find((card) => card.id === editingId.value) ?? null,
);

function editCard(id: number) {
    editingId.value = id;
    editOpen.value = true;
}

function confirmDelete() {
    router.delete(destroyDashboard([teamSlug.value, props.dashboard.id]).url, {
        onStart: () => (deletePending.value = true),
        onFinish: () => (deletePending.value = false),
    });
}
</script>

<template>
    <Head :title="dashboard.name" />

    <div class="flex flex-1 flex-col">
        <PageHeader :title="dashboard.name">
            <p data-test="dashboard-summary">
                <span class="font-medium text-foreground"
                    >{{ cards.length }}
                    {{ cards.length === 1 ? 'card' : 'cards' }}</span
                >
                · each card reads its own project and filters
            </p>
            <template #actions>
                <MetricsTabs :team-slug="teamSlug" :query="sharedQuery" />
            </template>
        </PageHeader>

        <div class="flex flex-wrap items-center gap-2 px-4 pb-5 md:px-10">
            <FilterSelect
                id="dashboard-range"
                label="Window"
                data-test="dashboard-range"
                :model-value="range"
                :options="rangeOptions"
                @update:model-value="pickRange"
            />
            <MetricsLiveToggle
                :live="live"
                :available="range !== 'custom'"
                :refreshing="refreshing"
                @update:live="live = $event"
            />
            <div class="ml-auto flex items-center gap-2">
                <Button data-test="dashboard-add-card" @click="picking = true">
                    <Plus /> Add card
                </Button>
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="text-muted-foreground"
                            aria-label="Dashboard actions"
                            data-test="dashboard-menu"
                        >
                            <MoreHorizontal class="size-4" />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" class="w-48">
                        <DropdownMenuItem
                            data-test="dashboard-rename"
                            @select="renaming = true"
                        >
                            Rename
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            class="text-destructive focus:text-destructive"
                            data-test="dashboard-delete"
                            @select="deleting = true"
                        >
                            Delete dashboard
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </div>

        <div
            v-if="cards.length === 0"
            class="flex flex-col items-start gap-4 border-t px-4 py-8 md:px-10"
            data-test="dashboard-empty"
        >
            <SurfaceMessage
                title="Nothing on this dashboard yet"
                :inset="false"
            >
                Put a saved chart here, or chart a metric in the explorer and
                choose Add to dashboard.
            </SurfaceMessage>
            <div class="flex flex-wrap items-center gap-2">
                <Button
                    data-test="dashboard-empty-add-card"
                    @click="picking = true"
                >
                    <Plus /> Add card
                </Button>
                <Button variant="ghost" class="text-muted-foreground" as-child>
                    <Link
                        :href="newCardHref"
                        data-test="dashboard-empty-explorer"
                    >
                        Chart a metric
                    </Link>
                </Button>
            </div>
        </div>

        <section
            v-else
            class="grid gap-x-10 gap-y-10 border-t px-4 py-8 md:px-10 lg:grid-cols-2"
            data-test="dashboard-cards"
        >
            <DashboardCardTile
                v-for="(card, index) in cards"
                :key="card.id"
                :card="card"
                :series="seriesOf(card.id)"
                :explorer-href="explorerHref(card)"
                :edit-href="explorerHref(card, true)"
                :first="index === 0"
                :last="index === cards.length - 1"
                @rename="editCard(card.id)"
                @move="move(card.id, $event)"
                @resize="resize(card.id, $event)"
                @remove="toggleCard(card.id, false)"
            />
        </section>

        <DashboardCardPicker
            v-model:open="picking"
            :dashboard-id="dashboard.id"
            :cards="library"
            :max="maxCards"
            :explorer-href="newCardHref"
            :busy="busy"
            @toggle="toggleCard"
        />

        <DashboardNameDialog
            v-model:open="renaming"
            :team-slug="teamSlug"
            :dashboard="dashboard"
        />

        <MetricCardDialog
            v-if="editing"
            v-model:open="editOpen"
            :team-slug="teamSlug"
            :dashboards="dashboards"
            :query="editing"
            :card="editing"
            :only="MAPPING_PROPS"
        />

        <ConfirmDeleteDialog
            v-model:open="deleting"
            title="Delete dashboard"
            :processing="deletePending"
            @confirm="confirmDelete"
        >
            This deletes "{{ dashboard.name }}" for the whole team. Its cards
            stay saved and can go on another dashboard.
        </ConfirmDeleteDialog>
    </div>
</template>
