<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { cn } from '@/lib/utils';
import { hosts as metricsHosts, index as metricsIndex } from '@/routes/metrics';
import { index as dashboardsIndex } from '@/routes/metrics/dashboards';

const props = defineProps<{
    teamSlug: string;
    /**
     * The window and project the tabs share, serialised on demand — the
     * same contract as `TracesTabs`: a preset window is relative, so the
     * query is built when the tab is followed, not when the page rendered.
     * Only what every view understands travels; a host or a metric belongs to
     * its own tab.
     */
    query: () => Record<string, string>;
}>();

const page = usePage();

const path = computed(() => page.url.split('?')[0]);

type Tab = {
    id: string;
    label: string;
    href: () => string;
    active: boolean;
};

const tabs = computed<Tab[]>(() => [
    {
        id: 'hosts',
        label: 'Hosts',
        href: () => metricsHosts(props.teamSlug, { query: props.query() }).url,
        active: path.value.endsWith('/metrics/hosts'),
    },
    {
        id: 'explorer',
        label: 'Explorer',
        href: () => metricsIndex(props.teamSlug, { query: props.query() }).url,
        active: path.value.endsWith('/metrics'),
    },
    {
        id: 'dashboards',
        label: 'Dashboards',
        href: () =>
            dashboardsIndex(props.teamSlug, { query: props.query() }).url,
        // One dashboard's page is inside this tab too.
        active: path.value.includes('/metrics/dashboards'),
    },
]);

/** Follow a tab with a query built now; modified clicks go to the browser. */
function follow(event: MouseEvent, tab: Tab) {
    if (
        event.button !== 0 ||
        event.metaKey ||
        event.ctrlKey ||
        event.shiftKey ||
        event.altKey
    ) {
        return;
    }

    event.preventDefault();
    router.visit(tab.href(), { preserveScroll: true });
}
</script>

<template>
    <!--
      Drawn as the shared segmented control (SegmentedControl's segment
      classes), but kept as its own links: the query must be built when a tab
      is followed, and SegmentedControl's hrefs are fixed at render time.
    -->
    <nav
        class="inline-flex h-9 max-w-full items-center gap-0.5 overflow-x-auto rounded-lg bg-muted p-[3px]"
        aria-label="Metric views"
        data-test="metrics-tabs"
    >
        <a
            v-for="tab in tabs"
            :key="tab.id"
            :href="tab.href()"
            :class="
                cn(
                    'inline-flex h-full items-center rounded-md px-3 text-sm font-medium whitespace-nowrap transition-colors focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none',
                    tab.active
                        ? 'bg-card text-foreground ring-1 ring-border'
                        : 'text-muted-foreground hover:text-foreground',
                )
            "
            :aria-current="tab.active ? 'page' : undefined"
            :data-test="`metrics-tab-${tab.id}`"
            @click="follow($event, tab)"
        >
            {{ tab.label }}
        </a>
    </nav>
</template>
