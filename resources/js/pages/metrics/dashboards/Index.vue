<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { MoreHorizontal, Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.vue';
import DashboardNameDialog from '@/components/DashboardNameDialog.vue';
import MetricCardDialog from '@/components/MetricCardDialog.vue';
import MetricsTabs from '@/components/MetricsTabs.vue';
import PageHeader from '@/components/PageHeader.vue';
import PageSection from '@/components/PageSection.vue';
import SurfaceMessage from '@/components/SurfaceMessage.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { presetForRange } from '@/lib/logs';
import { cardExplorerQuery, metricScopeQuery } from '@/lib/metrics';
import { index as metricsIndex } from '@/routes/metrics';
import { destroy as destroyCard } from '@/routes/metrics/cards';
import {
    index as dashboardsIndex,
    show as dashboardShow,
} from '@/routes/metrics/dashboards';
import type {
    DashboardOption,
    MetricFilters,
    MetricLibraryCard,
    Team,
} from '@/types';

const props = defineProps<{
    filters: MetricFilters;
    dashboards: DashboardOption[];
    cards: MetricLibraryCard[];
}>();

defineOptions({
    layout: (layoutProps: { currentTeam?: Team | null }) => ({
        breadcrumbs: [
            {
                title: 'Dashboards',
                href: layoutProps.currentTeam
                    ? dashboardsIndex(layoutProps.currentTeam.slug)
                    : '/',
            },
        ],
    }),
});

const page = usePage();

const teamSlug = computed(() => page.props.currentTeam?.slug ?? '');

const range = computed(() =>
    presetForRange(props.filters.from, props.filters.to),
);

const sharedQuery = () => metricScopeQuery(props.filters, range.value);

const creating = ref(false);

/*
 * The dialogs keep their card while they close, so the text does not change
 * under the closing animation; `open` is tracked apart from it.
 */
const editing = ref<MetricLibraryCard | null>(null);
const editOpen = ref(false);
const deleting = ref<MetricLibraryCard | null>(null);
const deleteOpen = ref(false);
const deletePending = ref(false);

function edit(card: MetricLibraryCard) {
    editing.value = card;
    editOpen.value = true;
}

function askDelete(card: MetricLibraryCard) {
    deleting.value = card;
    deleteOpen.value = true;
}

function confirmDelete() {
    if (!deleting.value) {
        return;
    }

    router.delete(destroyCard([teamSlug.value, deleting.value.id]).url, {
        preserveScroll: true,
        onStart: () => (deletePending.value = true),
        onFinish: () => (deletePending.value = false),
        onSuccess: () => (deleteOpen.value = false),
    });
}

const explorerHref = (card: MetricLibraryCard, editCard = false) =>
    metricsIndex(teamSlug.value, {
        query: cardExplorerQuery(card, props.filters, range.value, editCard),
    }).url;

/** The dashboards a card is on, by name. */
const dashboardsOf = (card: MetricLibraryCard) =>
    props.dashboards.filter((dashboard) =>
        card.dashboardIds.includes(dashboard.id),
    );
</script>

<template>
    <Head title="Dashboards" />

    <div class="flex flex-1 flex-col pb-10">
        <PageHeader title="Metrics" :eyebrow="['Dashboards']">
            <p data-test="dashboards-summary">
                Your saved charts, arranged by what you need to see together.
            </p>
            <template #actions>
                <MetricsTabs :team-slug="teamSlug" :query="sharedQuery" />
            </template>
        </PageHeader>

        <PageSection title="Dashboards" flush class="pt-2">
            <template #aside>
                <Button
                    size="sm"
                    data-test="dashboards-new"
                    @click="creating = true"
                >
                    <Plus /> New dashboard
                </Button>
            </template>

            <div
                v-if="dashboards.length === 0"
                class="flex flex-col items-start gap-4 px-4 py-8 md:px-10"
                data-test="dashboards-empty"
            >
                <SurfaceMessage title="No dashboards yet" :inset="false">
                    A dashboard puts saved metric charts side by side. Create
                    one here, or chart a metric in the explorer and choose Add
                    to dashboard.
                </SurfaceMessage>
                <div class="flex flex-wrap items-center gap-2">
                    <Button
                        data-test="dashboards-empty-new"
                        @click="creating = true"
                    >
                        <Plus /> New dashboard
                    </Button>
                    <Button
                        variant="ghost"
                        class="text-muted-foreground"
                        as-child
                    >
                        <Link
                            :href="
                                metricsIndex(teamSlug, { query: sharedQuery() })
                            "
                            data-test="dashboards-empty-explorer"
                        >
                            Open the explorer
                        </Link>
                    </Button>
                </div>
            </div>
            <Link
                v-for="dashboard in dashboards"
                v-else
                :key="dashboard.id"
                :href="
                    dashboardShow([teamSlug, dashboard.id], {
                        query: sharedQuery(),
                    })
                "
                class="flex items-center justify-between gap-6 border-b border-border/70 px-4 py-3.5 text-sm transition-colors hover:bg-muted/50 focus-visible:bg-muted/60 focus-visible:outline-none md:px-10"
                :data-test="`dashboard-row-${dashboard.id}`"
            >
                <span class="truncate font-medium text-foreground">{{
                    dashboard.name
                }}</span>
                <span class="shrink-0 text-xs text-muted-foreground">
                    {{ dashboard.cards }}
                    {{ dashboard.cards === 1 ? 'card' : 'cards' }}
                </span>
            </Link>
        </PageSection>

        <PageSection
            v-if="cards.length > 0"
            title="Cards"
            :note="`${cards.length} saved`"
            flush
        >
            <div
                v-for="card in cards"
                :key="card.id"
                class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-6 border-b border-border/70 px-4 py-3 text-sm md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] md:px-10"
                :data-test="`card-row-${card.id}`"
            >
                <div class="flex min-w-0 flex-col gap-1">
                    <Link
                        :href="explorerHref(card)"
                        class="truncate font-medium text-foreground underline-offset-4 hover:underline"
                        >{{ card.name }}</Link
                    >
                    <span
                        class="truncate font-mono text-xs text-muted-foreground"
                        >{{ card.metric }}</span
                    >
                </div>
                <p
                    class="col-start-1 truncate text-xs text-muted-foreground md:col-start-auto"
                >
                    <template v-if="dashboardsOf(card).length > 0">
                        <template
                            v-for="(dashboard, index) in dashboardsOf(card)"
                            :key="dashboard.id"
                            ><template v-if="index > 0">, </template
                            ><Link
                                :href="dashboardShow([teamSlug, dashboard.id])"
                                class="underline-offset-4 hover:text-foreground hover:underline"
                                >{{ dashboard.name }}</Link
                            ></template
                        >
                    </template>
                    <template v-else>Not on a dashboard</template>
                </p>
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="col-start-2 row-start-1 size-8 text-muted-foreground md:col-start-3"
                            :aria-label="`Actions for ${card.name}`"
                            :data-test="`card-menu-${card.id}`"
                        >
                            <MoreHorizontal class="size-4" />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" class="w-52">
                        <DropdownMenuItem
                            data-test="card-edit"
                            @select="edit(card)"
                        >
                            Name and dashboards
                        </DropdownMenuItem>
                        <DropdownMenuItem as-child>
                            <Link :href="explorerHref(card, true)"
                                >Edit chart</Link
                            >
                        </DropdownMenuItem>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem
                            class="text-destructive focus:text-destructive"
                            data-test="card-delete"
                            @select="askDelete(card)"
                        >
                            Delete card
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
        </PageSection>

        <DashboardNameDialog v-model:open="creating" :team-slug="teamSlug" />

        <MetricCardDialog
            v-if="editing"
            v-model:open="editOpen"
            :team-slug="teamSlug"
            :dashboards="dashboards"
            :query="editing"
            :card="editing"
        />

        <ConfirmDeleteDialog
            v-model:open="deleteOpen"
            title="Delete card"
            :processing="deletePending"
            @confirm="confirmDelete"
        >
            This deletes "{{ deleting?.name }}" and takes it off every
            dashboard. The metric's data is not touched.
        </ConfirmDeleteDialog>
    </div>
</template>
