<script setup lang="ts">
import { computed } from 'vue';
import { describeBar, UPTIME_BAR_CLASS, uptimeBarLevel } from '@/lib/uptime';
import { cn } from '@/lib/utils';
import type { UptimeDailyBar } from '@/types';

/**
 * A row of daily uptime bars, oldest on the left — a status strip, not a
 * chart, so plain divs rather than ECharts.
 *
 * A day fully up is neutral chrome; a day that lost time is data and takes
 * the severity ramp (warn above 99%, error below); a day nobody watched is
 * an empty slot. Every bar names its day, uptime and downtime on hover, so
 * the colour never carries the meaning alone.
 */
const props = withDefaults(
    defineProps<{
        bars: UptimeDailyBar[];
        /** CSS height of the strip. */
        height?: string;
        class?: string;
    }>(),
    { height: '1.5rem', class: undefined },
);

const rows = computed(() =>
    props.bars.map((bar) => ({
        ...bar,
        level: uptimeBarLevel(bar),
        title: describeBar(bar),
    })),
);

const label = computed(() => {
    const troubled = rows.value.filter(
        (bar) => bar.level === 'warn' || bar.level === 'error',
    ).length;

    return `Daily uptime over ${props.bars.length} days: ${
        troubled === 0
            ? 'no downtime'
            : `${troubled} ${troubled === 1 ? 'day' : 'days'} with downtime`
    }.`;
});
</script>

<template>
    <div
        :class="cn('flex w-full items-stretch gap-px', props.class)"
        :style="{ height }"
        role="img"
        :aria-label="label"
        data-test="uptime-bars"
    >
        <span
            v-for="bar in rows"
            :key="bar.date"
            :class="
                cn(
                    'min-w-[2px] flex-1 rounded-[1px] transition-opacity hover:opacity-70',
                    UPTIME_BAR_CLASS[bar.level],
                )
            "
            :title="bar.title"
            :data-level="bar.level"
        />
    </div>
</template>
