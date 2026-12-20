<script setup lang="ts">
import { computed } from 'vue';
import ChartCanvas from '@/components/ChartCanvas.vue';
import StorageBusy from '@/components/StorageBusy.vue';
import SurfaceMessage from '@/components/SurfaceMessage.vue';
import { Skeleton } from '@/components/ui/skeleton';
import { useChartTokens } from '@/composables/useChartTokens';
import type { BilisChartOption } from '@/lib/echarts';
import { formatDuration, formatResponseMs } from '@/lib/uptime';
import type { UptimeResponseTimes } from '@/types';

/**
 * One uptime check's response time, one line per probe region.
 *
 * Each region is a data series and spends the chart palette in order. A
 * bucket that held a failed run is shaded in the severity-error token on its
 * region's line — the one thing on this chart that means something broke —
 * and a failed run has no response time, so the line breaks there rather
 * than dipping to zero. `responseTimes` is null while the deferred prop
 * loads.
 */
const props = withDefaults(
    defineProps<{
        responseTimes: UptimeResponseTimes | null;
        height?: string | number;
    }>(),
    { height: '14rem' },
);

const { tokens } = useChartTokens();

const regions = computed(() => props.responseTimes?.regions ?? []);

const hasPoints = computed(() =>
    regions.value.some(
        (region) =>
            region.points.some((point) => point[1] !== null) ||
            region.failures.length > 0,
    ),
);

const failures = computed(() =>
    regions.value.reduce((total, region) => total + region.failures.length, 0),
);

const step = computed(() => (props.responseTimes?.interval ?? 60) * 1000);

const option = computed<BilisChartOption>(() => {
    const palette = tokens.value.palette;
    const error = tokens.value.severity.error;

    return {
        animation: false,
        grid: { left: 8, right: 16, top: 24, bottom: 8, containLabel: true },
        legend: {
            show: regions.value.length > 1,
            type: 'scroll',
            top: 0,
            left: 0,
            icon: 'roundRect',
            itemWidth: 10,
            itemHeight: 3,
        },
        tooltip: {
            trigger: 'axis',
            valueFormatter: (value: unknown) =>
                formatResponseMs(typeof value === 'number' ? value : null),
        },
        xAxis: {
            type: 'time',
            min: props.responseTimes
                ? new Date(props.responseTimes.from).getTime()
                : undefined,
            max: props.responseTimes
                ? new Date(props.responseTimes.to).getTime()
                : undefined,
            axisLabel: { hideOverlap: true },
            splitLine: { show: false },
        },
        yAxis: {
            type: 'value',
            axisLabel: {
                formatter: (value: number) => formatResponseMs(value),
            },
        },
        series: regions.value.map((region, index) => ({
            type: 'line' as const,
            name: region.region,
            showSymbol: false,
            connectNulls: false,
            lineStyle: { width: 1.5 },
            color: palette[index % Math.max(1, palette.length)],
            emphasis: { focus: 'series' as const },
            data: region.points.map((point) => [point[0] * 1000, point[1]]),
            markArea: {
                silent: true,
                itemStyle: { color: error, opacity: 0.12 },
                data: region.failures.map((bucket) => [
                    { xAxis: bucket * 1000 },
                    { xAxis: bucket * 1000 + step.value },
                ]),
            },
        })),
    } as BilisChartOption;
});

const label = computed(
    () =>
        `Response time by region: ${regions.value.map((region) => region.region).join(', ')}; ${
            failures.value === 0
                ? 'no failed runs'
                : `${failures.value} ${failures.value === 1 ? 'interval' : 'intervals'} with failed runs`
        }.`,
);
</script>

<template>
    <div class="flex flex-col gap-2" data-test="uptime-response-chart">
        <div
            v-if="responseTimes && !responseTimes.unavailable && hasPoints"
            class="flex items-baseline justify-between gap-4 text-xs text-muted-foreground"
        >
            <p>
                Average response time per
                {{ formatDuration(responseTimes.interval) }}, successful runs
                only
            </p>
            <p data-test="uptime-response-failures">
                <span
                    :class="
                        failures > 0
                            ? 'font-medium text-severity-error'
                            : 'text-muted-foreground'
                    "
                    >{{
                        failures === 0
                            ? 'No failed runs'
                            : `${failures} ${failures === 1 ? 'interval' : 'intervals'} with failures`
                    }}</span
                >
            </p>
        </div>

        <Skeleton
            v-if="!responseTimes"
            class="w-full"
            :style="{
                height: typeof height === 'number' ? `${height}px` : height,
            }"
        />

        <StorageBusy
            v-else-if="responseTimes.unavailable"
            store="Metric storage"
            :inset="false"
            class="py-6"
        />

        <SurfaceMessage
            v-else-if="!hasPoints"
            :inset="false"
            class="py-6"
            title="No runs in this range"
            data-test="uptime-response-empty"
        >
            The probes report each run within a minute or two of it. A new or
            just-resumed check fills in shortly.
        </SurfaceMessage>

        <ChartCanvas
            v-else
            :option="option"
            :height="height"
            :aria-label="label"
        />
    </div>
</template>
