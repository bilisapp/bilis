<script setup lang="ts">
import { formatRelativeTime } from '@/lib/logs';
import { formatLocalTime, formatResponseMs } from '@/lib/uptime';
import { cn } from '@/lib/utils';
import type { UptimeAgentCheck } from '@/types';

/**
 * The checks a team's own agents run from inside their boxes
 * (`install.sh --check`): one row per host and URL with its latest result.
 * Read-only — nothing judges these, so there is no state and no incident,
 * only what the agent last saw.
 *
 * Only a failing row takes a hue: the severity-error dot and its word, with
 * the error the agent hit when there was no answer at all. Full-bleed, on
 * the page gutter like every other list.
 */
defineProps<{
    checks: UptimeAgentCheck[];
}>();

const GRID =
    'grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-5 gap-y-0.5 md:grid-cols-[10rem_minmax(0,1fr)_6.5rem_4.5rem_3.5rem_5.5rem]';
</script>

<template>
    <div class="border-t" data-test="agent-checks">
        <header
            :class="
                cn(
                    GRID,
                    'hidden border-b column-header px-4 py-2.5 md:grid md:px-10',
                )
            "
        >
            <span>Host</span>
            <span>URL</span>
            <span class="text-right">Last seen</span>
            <span class="text-right">Time</span>
            <span class="text-right">Status</span>
            <span class="text-right">Result</span>
        </header>
        <div
            v-for="check in checks"
            :key="`${check.projectId}|${check.host}|${check.url}`"
            :class="cn(GRID, 'border-b border-border/70 px-4 py-2.5 md:px-10')"
            :data-test="`agent-check-${check.host}`"
        >
            <div class="flex min-w-0 flex-col">
                <span
                    class="truncate font-mono text-xs text-foreground"
                    :title="check.host"
                    >{{ check.host || '—' }}</span
                >
                <span
                    v-if="check.projectName"
                    class="truncate text-[11px] text-muted-foreground"
                    >{{ check.projectName }}</span
                >
            </div>
            <div class="col-span-2 flex min-w-0 flex-col md:col-span-1">
                <span
                    class="truncate font-mono text-xs text-foreground/80"
                    :title="check.url"
                    >{{ check.url }}</span
                >
                <span
                    v-if="check.error"
                    class="truncate font-mono text-[11px] text-muted-foreground"
                    :title="check.error"
                    >{{ check.error }}</span
                >
            </div>
            <time
                class="hidden text-right text-xs text-muted-foreground tabular-nums md:block"
                :datetime="check.lastSeen"
                :title="formatLocalTime(check.lastSeen).utc"
                >{{ formatRelativeTime(check.lastSeen) }}</time
            >
            <span
                class="hidden text-right font-mono text-xs text-foreground tabular-nums md:block"
                >{{ formatResponseMs(check.ms) }}</span
            >
            <span
                class="hidden text-right font-mono text-xs text-foreground tabular-nums md:block"
                >{{ check.status ?? '—' }}</span
            >
            <span
                class="col-start-2 row-start-1 inline-flex items-center justify-end gap-1.5 text-xs font-medium md:col-start-auto md:row-start-auto"
                :data-test="`agent-check-result-${check.failing ? 'failing' : 'ok'}`"
            >
                <span
                    v-if="check.failing"
                    class="size-1.5 rounded-full bg-severity-error"
                    aria-hidden="true"
                />
                <span
                    :class="
                        check.failing
                            ? 'text-severity-error'
                            : 'text-muted-foreground'
                    "
                    >{{ check.failing ? 'Failing' : 'OK' }}</span
                >
            </span>
        </div>
    </div>
</template>
