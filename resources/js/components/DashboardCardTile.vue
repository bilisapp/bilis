<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { MoreHorizontal } from '@lucide/vue';
import MetricChart from '@/components/MetricChart.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';
import type {
    DashboardCard,
    DashboardCardWidth,
    MetricSeriesResult,
} from '@/types';

/**
 * One card on a dashboard: its chart, and a menu for the card and its place.
 *
 * The menu separates the two on purpose. Editing changes the card on every
 * dashboard; moving, resizing and removing only touch this one.
 */
defineProps<{
    card: DashboardCard;
    /** Deferred: absent until the card's own chart has been read. */
    series?: MetricSeriesResult;
    /** The card's query in the explorer, ready to be changed. */
    editHref: string;
    explorerHref: string;
    first?: boolean;
    last?: boolean;
}>();

const emit = defineEmits<{
    (event: 'rename'): void;
    (event: 'move', step: -1 | 1): void;
    (event: 'resize', width: DashboardCardWidth): void;
    (event: 'remove'): void;
}>();
</script>

<template>
    <MetricChart
        :series="series"
        :metric="card.metric"
        :title="card.name"
        height="14rem"
        :class="cn(card.width === 'full' && 'lg:col-span-2')"
        :data-test="`dashboard-card-${card.id}`"
    >
        <template #actions>
            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <Button
                        variant="ghost"
                        size="icon"
                        class="size-7 text-muted-foreground"
                        :aria-label="`Actions for ${card.name}`"
                        :data-test="`dashboard-card-menu-${card.id}`"
                    >
                        <MoreHorizontal class="size-4" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="w-52">
                    <DropdownMenuItem as-child>
                        <Link :href="explorerHref">Open in explorer</Link>
                    </DropdownMenuItem>
                    <DropdownMenuItem as-child>
                        <Link :href="editHref" data-test="dashboard-card-edit"
                            >Edit chart</Link
                        >
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        data-test="dashboard-card-rename"
                        @select="emit('rename')"
                    >
                        Name and dashboards
                    </DropdownMenuItem>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem
                        :disabled="first"
                        data-test="dashboard-card-earlier"
                        @select="emit('move', -1)"
                    >
                        Move earlier
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        :disabled="last"
                        data-test="dashboard-card-later"
                        @select="emit('move', 1)"
                    >
                        Move later
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        data-test="dashboard-card-width"
                        @select="
                            emit(
                                'resize',
                                card.width === 'full' ? 'half' : 'full',
                            )
                        "
                    >
                        {{
                            card.width === 'full'
                                ? 'Make half width'
                                : 'Make full width'
                        }}
                    </DropdownMenuItem>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem
                        data-test="dashboard-card-remove"
                        @select="emit('remove')"
                    >
                        Remove from dashboard
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </template>
    </MetricChart>
</template>
