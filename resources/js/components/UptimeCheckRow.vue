<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { BellOff } from '@lucide/vue';
import { computed } from 'vue';
import UptimeBars from '@/components/UptimeBars.vue';
import UptimeStateBadge from '@/components/UptimeStateBadge.vue';
import {
    displayState,
    formatLocalTime,
    formatResponseMs,
    formatTlsDays,
    formatUptime,
    tlsClass,
    UPTIME_ROW_GRID,
} from '@/lib/uptime';
import { cn } from '@/lib/utils';
import { show as uptimeShow } from '@/routes/uptime';
import type { UptimeCheckRow } from '@/types';

/**
 * One check in the Uptime list: state, name, the request it makes, the last
 * response time, thirty days of bars, the 30-day uptime and the days left on
 * its certificate. The whole row opens the check.
 *
 * The state badge and the bars carry the data colour; a certificate takes
 * the warn token inside two weeks and the error token inside three days. A
 * paused check is dimmed, a muted one wears a bell — muting silences
 * notifications, not the page. Columns come from `UPTIME_ROW_GRID`, which
 * the page's column header shares.
 */
const props = defineProps<{
    check: UptimeCheckRow;
    teamSlug: string;
}>();

const state = computed(() => displayState(props.check));

const mutedUntil = computed(() =>
    props.check.mutedUntil ? formatLocalTime(props.check.mutedUntil) : null,
);

const failing = computed(() =>
    props.check.enabled &&
    props.check.state !== 'up' &&
    props.check.failingRegions.length
        ? props.check.failingRegions.join(', ')
        : null,
);
</script>

<template>
    <Link
        :href="uptimeShow([teamSlug, check.id]).url"
        :class="
            cn(
                UPTIME_ROW_GRID,
                'border-b border-border/70 px-4 py-3 transition-colors hover:bg-muted/50 focus-visible:bg-muted/50 focus-visible:outline-none md:px-10',
                !check.enabled && 'text-muted-foreground',
            )
        "
        :data-test="`uptime-check-${check.id}`"
    >
        <div>
            <UptimeStateBadge :state="state" />
        </div>

        <div class="flex min-w-0 flex-col gap-0.5">
            <div class="flex min-w-0 items-center gap-2">
                <span
                    :class="
                        cn(
                            'truncate text-sm font-semibold',
                            check.enabled
                                ? 'text-foreground'
                                : 'text-muted-foreground',
                        )
                    "
                    :title="check.name"
                    >{{ check.name }}</span
                >
                <span
                    v-if="mutedUntil"
                    class="inline-flex shrink-0 text-muted-foreground"
                    :title="`Muted until ${mutedUntil.local}`"
                    data-test="uptime-check-muted"
                >
                    <BellOff class="size-3.5" aria-hidden="true" />
                    <span class="sr-only"
                        >Muted until {{ mutedUntil.local }}</span
                    >
                </span>
            </div>
            <p
                class="truncate text-xs text-muted-foreground"
                :title="check.url"
            >
                <span class="font-mono text-foreground/80"
                    >{{ check.method }} {{ check.host }}</span
                >
                · {{ check.project.name }}
                <template v-if="failing">
                    ·
                    <span class="text-foreground"
                        >failing in {{ failing }}</span
                    >
                </template>
            </p>
        </div>

        <span
            class="hidden text-right font-mono text-xs text-foreground tabular-nums md:block"
            :title="
                check.lastStatusCode !== null
                    ? `HTTP ${check.lastStatusCode}`
                    : (check.lastError ?? undefined)
            "
            >{{ formatResponseMs(check.lastResponseMs) }}</span
        >

        <UptimeBars
            :bars="check.daily"
            height="1.25rem"
            class="hidden md:flex"
        />

        <span
            class="text-right font-mono text-sm text-foreground tabular-nums"
            data-test="uptime-check-uptime"
            >{{ formatUptime(check.uptime30d) }}</span
        >

        <span
            :class="
                cn(
                    'hidden text-right font-mono text-xs tabular-nums md:block',
                    tlsClass(check.tlsDaysLeft),
                )
            "
            :title="
                check.tlsExpiresAt
                    ? `Certificate expires ${formatLocalTime(check.tlsExpiresAt).local}`
                    : 'No certificate'
            "
            >{{ formatTlsDays(check.tlsDaysLeft) }}</span
        >
    </Link>
</template>
