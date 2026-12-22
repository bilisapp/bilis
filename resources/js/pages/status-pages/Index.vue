<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowUpRight, Plus } from '@lucide/vue';
import { computed } from 'vue';
import PageHeader from '@/components/PageHeader.vue';
import PageSection from '@/components/PageSection.vue';
import SurfaceMessage from '@/components/SurfaceMessage.vue';
import { Button } from '@/components/ui/button';
import {
    create as statusPageCreate,
    edit as statusPageEdit,
    index as statusPagesIndex,
} from '@/routes/status-pages';
import { index as uptimeIndex } from '@/routes/uptime';
import type { StatusPageRow, Team } from '@/types';

/** The team's public status pages (specs/status-pages.md). */
defineProps<{ pages: StatusPageRow[] }>();

defineOptions({
    layout: (layoutProps: { currentTeam?: Team | null }) => ({
        breadcrumbs: [
            {
                title: 'Uptime',
                href: layoutProps.currentTeam
                    ? uptimeIndex(layoutProps.currentTeam.slug)
                    : '/',
            },
            {
                title: 'Status pages',
                href: layoutProps.currentTeam
                    ? statusPagesIndex(layoutProps.currentTeam.slug)
                    : '/',
            },
        ],
    }),
});

const page = usePage();

const teamSlug = computed(() => page.props.currentTeam?.slug ?? '');
</script>

<template>
    <Head title="Status pages" />

    <div class="flex flex-1 flex-col pb-16">
        <PageHeader title="Status pages">
            <p>Show your customers whether your services are working</p>
            <template #actions>
                <Button as-child data-test="status-page-create">
                    <Link :href="statusPageCreate(teamSlug).url">
                        <Plus /> New status page
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <div
            v-if="pages.length === 0"
            class="px-4 pt-8 md:px-10"
            data-test="status-pages-empty"
        >
            <SurfaceMessage title="No status pages yet" :inset="false">
                A status page is a public address showing the uptime checks you
                choose, under names your customers know. During an outage you
                can write there what is going on.
            </SurfaceMessage>
        </div>

        <PageSection
            v-else
            title="Pages"
            :note="String(pages.length)"
            flush
            class="pt-8"
        >
            <ul>
                <li
                    v-for="statusPage in pages"
                    :key="statusPage.id"
                    class="flex items-center gap-4 border-b pr-4 hover:bg-muted/40 md:pr-10"
                    data-test="status-page-row"
                >
                    <Link
                        :href="statusPageEdit([teamSlug, statusPage.id]).url"
                        class="min-w-0 flex-1 py-3 pl-4 md:pl-10"
                    >
                        <span class="block truncate text-sm font-medium">{{
                            statusPage.name
                        }}</span>
                        <span
                            class="block truncate font-mono text-xs text-muted-foreground"
                            >{{ statusPage.publicUrl }}</span
                        >
                    </Link>
                    <span class="shrink-0 text-xs text-muted-foreground">
                        {{ statusPage.checks }}
                        {{ statusPage.checks === 1 ? 'service' : 'services' }}
                    </span>
                    <Button
                        v-if="statusPage.published"
                        variant="ghost"
                        size="sm"
                        as-child
                    >
                        <a
                            :href="statusPage.publicUrl"
                            target="_blank"
                            rel="noopener"
                            >Open <ArrowUpRight
                        /></a>
                    </Button>
                    <span v-else class="px-3 text-xs text-muted-foreground"
                        >Not published</span
                    >
                </li>
            </ul>
        </PageSection>
    </div>
</template>
