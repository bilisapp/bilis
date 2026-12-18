<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { BookOpen, ChartLine, Play, Waypoints } from '@lucide/vue';
import { computed, ref, useId } from 'vue';
import FilterSelect from '@/components/FilterSelect.vue';
import LogQueryBar from '@/components/LogQueryBar.vue';
import LogQuerySyntaxDialog from '@/components/LogQuerySyntaxDialog.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { appendTerm, parseLogQuery, queryServiceLabel } from '@/lib/logQuery';
import { RANGE_PRESETS } from '@/lib/logs';
import { cn } from '@/lib/utils';
import type { LogProject, LogRangePreset } from '@/types';

/**
 * The log viewer's question. The query and its window are one control, with
 * Live and Run beside it; underneath, the project (a scope, so not part of the
 * query), the service chip, which edits the query's `service:` term, and the
 * way to the same window in the other signals.
 *
 * Severity is the volume chart's legend ({@link LogsSeverityFilter}), which
 * edits `level:` the same way. Step back and reset live in the page header.
 */
const props = withDefaults(
    defineProps<{
        projects: LogProject[];
        /** The service names seen for the projects in scope; deferred, so it can arrive late. */
        services?: string[];
        attributeKeys?: string[];
        attributeValues?: Record<string, string[]>;
        project: string | null;
        /** The query as typed, which is not necessarily the one on screen. */
        query: string;
        showQueryError?: boolean;
        range: LogRangePreset;
        from: string;
        to: string;
        liveTail: boolean;
        /** A query is on its way to the server. */
        running?: boolean;
        /** Where the other signals are, over the same window and scope. */
        tracesHref?: string;
        metricsHref?: string;
    }>(),
    {
        services: () => [],
        attributeKeys: () => [],
        attributeValues: () => ({}),
        showQueryError: false,
        running: false,
        tracesHref: undefined,
        metricsHref: undefined,
    },
);

const emit = defineEmits<{
    (event: 'update:project', value: string | null): void;
    (event: 'update:service', value: string | null): void;
    (event: 'update:query', value: string): void;
    (event: 'update:range', value: LogRangePreset): void;
    (event: 'update:window', value: { from: string; to: string }): void;
    (event: 'update:liveTail', value: boolean): void;
    (event: 'run'): void;
    (event: 'need-keys'): void;
    (event: 'need-values', key: string): void;
}>();

const syntaxOpen = ref(false);

const service = computed(() => queryServiceLabel(props.query));

const errorId = useId();

const queryError = computed(() =>
    props.showQueryError ? parseLogQuery(props.query).error : null,
);

const projectOptions = computed(() =>
    props.projects.map((item) => ({ value: item.slug, label: item.name })),
);

/**
 * The options the picker offers.
 *
 * A service the reader arrived with — from a shared link, or one that has gone
 * quiet since — is kept in the list, so the control never shows a value it
 * cannot explain.
 */
const serviceOptions = computed(() => {
    const names = new Set(props.services);

    if (service.value) {
        names.add(service.value);
    }

    return [...names].sort((a, b) => a.localeCompare(b));
});

const rangeOptions = [
    ...RANGE_PRESETS.map((preset) => ({
        value: preset.value as string,
        label: preset.label,
    })),
    { value: 'custom', label: 'Custom range' },
];

const customFrom = computed({
    get: () => toLocalInput(props.from),
    set: (value: string) =>
        emit('update:window', {
            from: fromLocalInput(value, props.from),
            to: props.to,
        }),
});

const customTo = computed({
    get: () => toLocalInput(props.to),
    set: (value: string) =>
        emit('update:window', {
            from: props.from,
            to: fromLocalInput(value, props.to),
        }),
});

function toLocalInput(value: string): string {
    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    const offset = date.getTimezoneOffset() * 60_000;

    return new Date(date.getTime() - offset).toISOString().slice(0, 16);
}

function fromLocalInput(value: string, fallback: string): string {
    if (!value) {
        return fallback;
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime()) ? fallback : date.toISOString();
}
</script>

<template>
    <div class="flex flex-col gap-2" data-test="logs-toolbar">
        <div class="flex flex-wrap items-stretch gap-2 sm:flex-nowrap">
            <div
                class="flex h-11 w-full min-w-0 items-center rounded-lg border border-input transition-shadow focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50 sm:w-auto sm:flex-1"
            >
                <LogQueryBar
                    class="h-full"
                    :model-value="query"
                    :services="services"
                    :attribute-keys="attributeKeys"
                    :attribute-values="attributeValues"
                    :show-error="showQueryError"
                    :described-by="errorId"
                    @update:model-value="emit('update:query', $event)"
                    @run="emit('run')"
                    @need-keys="emit('need-keys')"
                    @need-values="emit('need-values', $event)"
                />

                <Button
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    class="shrink-0 text-muted-foreground"
                    title="Query syntax"
                    aria-label="Query syntax"
                    data-test="logs-query-syntax-open"
                    @click="syntaxOpen = true"
                >
                    <BookOpen class="size-4" />
                </Button>
                <span class="mx-1 h-5 w-px bg-border" aria-hidden="true" />
                <div class="shrink-0 pr-1">
                    <FilterSelect
                        id="logs-range"
                        bare
                        label="Window"
                        data-test="logs-range"
                        :model-value="range"
                        :options="rangeOptions"
                        @update:model-value="
                            emit(
                                'update:range',
                                ($event ?? range) as LogRangePreset,
                            )
                        "
                    />
                </div>
            </div>

            <Button
                type="button"
                variant="outline"
                class="h-11 flex-1 rounded-lg sm:flex-none"
                data-test="logs-live-tail"
                :aria-pressed="liveTail"
                @click="emit('update:liveTail', !liveTail)"
            >
                <span class="relative flex size-2 items-center justify-center">
                    <span
                        v-if="liveTail"
                        class="absolute inline-flex size-2 animate-ping rounded-full bg-severity-info opacity-60 motion-reduce:hidden"
                    />
                    <span
                        :class="
                            cn(
                                'relative inline-flex size-2 rounded-full',
                                liveTail
                                    ? 'bg-severity-info'
                                    : 'ring-[1.5px] ring-current ring-inset',
                            )
                        "
                    />
                </span>
                {{ liveTail ? 'Live' : 'Go live' }}
            </Button>

            <Button
                type="button"
                class="h-11 flex-1 rounded-lg sm:flex-none"
                data-test="logs-run"
                :aria-busy="running"
                @click="emit('run')"
            >
                <Spinner v-if="running" class="size-4" />
                <Play v-else class="size-4 fill-current" />
                Run
            </Button>
        </div>

        <p
            v-if="queryError"
            :id="errorId"
            role="alert"
            class="text-xs text-destructive"
            data-test="logs-query-error"
        >
            {{ queryError.message }}
        </p>

        <div class="flex flex-wrap items-center gap-2">
            <FilterSelect
                id="logs-project"
                label="Project"
                all-label="All projects"
                data-test="logs-project"
                :model-value="project"
                :options="projectOptions"
                @update:model-value="emit('update:project', $event)"
            />

            <FilterSelect
                id="logs-service"
                label="Service"
                all-label="All services"
                data-test="logs-service"
                :model-value="service"
                :options="
                    serviceOptions.map((name) => ({ value: name, label: name }))
                "
                @update:model-value="emit('update:service', $event)"
            />

            <template v-if="range === 'custom'">
                <Label class="sr-only" for="logs-from">From</Label>
                <Input
                    id="logs-from"
                    v-model="customFrom"
                    type="datetime-local"
                    class="h-9 w-52 rounded-lg"
                />
                <span class="text-xs text-muted-foreground">to</span>
                <Label class="sr-only" for="logs-to">To</Label>
                <Input
                    id="logs-to"
                    v-model="customTo"
                    type="datetime-local"
                    class="h-9 w-52 rounded-lg"
                />
            </template>

            <nav
                v-if="tracesHref && metricsHref"
                class="flex items-center gap-1 sm:ml-auto"
                aria-label="The same window in"
            >
                <span class="mr-1 text-xs text-muted-foreground"
                    >Same window in</span
                >
                <Button as-child variant="ghost" size="sm">
                    <Link :href="tracesHref" data-test="logs-to-traces">
                        <Waypoints class="size-3.5" /> Traces
                    </Link>
                </Button>
                <Button as-child variant="ghost" size="sm">
                    <Link :href="metricsHref" data-test="logs-to-metrics">
                        <ChartLine class="size-3.5" /> Metrics
                    </Link>
                </Button>
            </nav>
        </div>

        <LogQuerySyntaxDialog
            v-model:open="syntaxOpen"
            @example="emit('update:query', appendTerm(query, $event))"
        />
    </div>
</template>
