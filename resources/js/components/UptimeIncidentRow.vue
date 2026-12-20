<script setup lang="ts">
import { ArrowUpRight } from '@lucide/vue';
import { computed } from 'vue';
import { causeLabel, formatDuration, formatLocalTime } from '@/lib/uptime';
import { cn } from '@/lib/utils';
import type { UptimeIncident } from '@/types';

/**
 * One incident on a check's page: when it started and ended (the reader's
 * zone, UTC on hover), how long it lasted, why, where, and what the target
 * answered — with the project's logs over the same window one click away.
 *
 * An ongoing incident carries the severity-error dot and says "Ongoing"; an
 * ended one is the same dot hollowed, the way alert history marks a
 * recovery. Nothing else here is coloured.
 */
const props = defineProps<{
    incident: UptimeIncident;
}>();

const started = computed(() => formatLocalTime(props.incident.startedAt));

const ended = computed(() =>
    props.incident.endedAt ? formatLocalTime(props.incident.endedAt) : null,
);

const ongoing = computed(() => props.incident.endedAt === null);

const answer = computed(() => {
    const parts = [
        props.incident.statusCode !== null
            ? `HTTP ${props.incident.statusCode}`
            : null,
        props.incident.errorMessage || null,
    ].filter((part): part is string => part !== null);

    return parts.join(' · ');
});

const regions = computed(() => (props.incident.regions ?? []).join(', '));
</script>

<template>
    <div
        class="grid grid-cols-[minmax(0,1fr)_auto] items-start gap-x-5 gap-y-1 border-b border-border/70 px-4 py-3 md:grid-cols-[9rem_9rem_6rem_minmax(0,1fr)_7rem] md:px-10"
        :data-test="`uptime-incident-${incident.id}`"
    >
        <div class="flex items-center gap-2 pt-0.5">
            <span
                :class="
                    cn(
                        'size-2 shrink-0 rounded-full',
                        ongoing
                            ? 'bg-severity-error'
                            : 'ring-1 ring-severity-error ring-inset',
                    )
                "
                aria-hidden="true"
            />
            <time
                class="text-xs text-foreground tabular-nums"
                :datetime="incident.startedAt"
                :title="started.utc"
                >{{ started.local }}</time
            >
        </div>

        <span class="hidden pt-0.5 text-xs tabular-nums md:block">
            <span
                v-if="ongoing"
                class="font-medium text-severity-error"
                data-test="uptime-incident-ongoing"
                >Ongoing</span
            >
            <time
                v-else-if="ended"
                class="text-muted-foreground"
                :datetime="incident.endedAt ?? undefined"
                :title="ended.utc"
                >{{ ended.local }}</time
            >
        </span>

        <span
            class="pt-0.5 text-right font-mono text-xs text-foreground tabular-nums md:text-left"
            >{{ formatDuration(incident.durationSeconds) }}</span
        >

        <div class="col-span-2 flex min-w-0 flex-col gap-0.5 md:col-span-1">
            <p class="truncate text-sm text-foreground">
                {{ causeLabel(incident.cause) }}
                <span v-if="regions" class="text-xs text-muted-foreground">
                    · {{ regions }}</span
                >
                <span
                    v-if="ongoing"
                    class="text-xs font-medium text-severity-error md:hidden"
                >
                    · Ongoing</span
                >
            </p>
            <p
                v-if="answer"
                class="line-clamp-2 font-mono text-xs break-all text-muted-foreground"
                :title="answer"
            >
                {{ answer }}
            </p>
        </div>

        <a
            :href="incident.logsHref"
            class="col-span-2 inline-flex items-center gap-1 pt-0.5 text-xs text-muted-foreground transition-colors hover:text-foreground md:col-span-1 md:justify-end"
            data-test="uptime-incident-logs"
        >
            Open logs
            <ArrowUpRight class="size-3" aria-hidden="true" />
        </a>
    </div>
</template>
