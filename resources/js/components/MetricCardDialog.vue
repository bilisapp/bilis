<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { suggestedCardName } from '@/lib/metrics';
import { store, update } from '@/routes/metrics/cards';
import type { DashboardOption, MetricFilters } from '@/types';

/**
 * Save a chart as a card and tick the dashboards it belongs on.
 *
 * One dialog for both directions: without `card` it saves `query` as a new
 * one, with it the card is changed everywhere it is shown. The ticks are the
 * whole mapping — a dashboard left unticked loses the card.
 */
const props = defineProps<{
    open: boolean;
    teamSlug: string;
    dashboards: DashboardOption[];
    /** What the card charts, spelled like the explorer's filters. */
    query: Omit<MetricFilters, 'from' | 'to'>;
    /** The card being changed, with the dashboards it is on now. */
    card?: { id: number; name: string; dashboardIds: number[] } | null;
    /** Reload only these props after saving, so a chart is not read again. */
    only?: string[];
}>();

const emit = defineEmits<{
    (event: 'update:open', value: boolean): void;
}>();

const form = useForm({
    name: '',
    dashboard_ids: [] as number[],
    new_dashboard: '',
});

/** Start from what is true now each time it opens, not from the last draft. */
watch(
    () => props.open,
    (open) => {
        if (!open) {
            return;
        }

        form.clearErrors();
        form.name = props.card?.name ?? suggestedCardName(props.query);
        form.dashboard_ids = [...(props.card?.dashboardIds ?? [])];
        form.new_dashboard = '';
    },
    { immediate: true },
);

/** A bad id is reported per item; the reader only needs the sentence. */
const dashboardError = computed(
    () =>
        Object.entries(form.errors).find(([key]) =>
            key.startsWith('dashboard_ids'),
        )?.[1],
);

/** The chart itself was refused: its metric, project or a filter. */
const chartError = computed(
    () =>
        Object.entries(form.errors).find(
            ([key]) => !/^(name|new_dashboard|dashboard_ids)/.test(key),
        )?.[1],
);

function toggle(id: number, on: boolean) {
    form.dashboard_ids = on
        ? [...form.dashboard_ids, id]
        : form.dashboard_ids.filter((other) => other !== id);
}

function submit() {
    const request = form.transform((data) => ({
        name: data.name,
        dashboard_ids: data.dashboard_ids,
        new_dashboard: data.new_dashboard.trim() || null,
        project: props.query.project,
        metric: props.query.metric,
        service: props.query.service,
        where: props.query.where,
        group_by: props.query.groupBy,
        agg: props.query.agg,
    }));

    const options = {
        preserveScroll: true,
        preserveState: true,
        ...(props.only ? { only: props.only } : {}),
        onSuccess: () => emit('update:open', false),
    };

    if (props.card) {
        request.put(update([props.teamSlug, props.card.id]).url, options);
    } else {
        request.post(store(props.teamSlug).url, options);
    }
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent>
            <form class="space-y-6" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>{{
                        card ? 'Update card' : 'Add to dashboard'
                    }}</DialogTitle>
                    <DialogDescription>
                        <template v-if="card">
                            The change shows on every dashboard the card is on.
                        </template>
                        <template v-else>
                            Saves this chart as a card. One card can be on
                            several dashboards.
                        </template>
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label for="metric-card-name">Card name</Label>
                    <Input
                        id="metric-card-name"
                        v-model="form.name"
                        data-test="metric-card-name"
                        maxlength="120"
                        required
                    />
                    <InputError :message="form.errors.name" />
                </div>

                <fieldset class="grid gap-2">
                    <legend class="mb-2 text-sm leading-none font-medium">
                        Dashboards
                    </legend>
                    <ul
                        v-if="dashboards.length > 0"
                        class="max-h-56 overflow-y-auto rounded-lg border"
                    >
                        <li
                            v-for="dashboard in dashboards"
                            :key="dashboard.id"
                            class="border-b border-border/60 last:border-b-0"
                        >
                            <Label
                                :for="`metric-card-dashboard-${dashboard.id}`"
                                class="flex cursor-pointer items-center gap-3 px-3 py-2.5 font-normal hover:bg-muted/50"
                            >
                                <Checkbox
                                    :id="`metric-card-dashboard-${dashboard.id}`"
                                    :model-value="
                                        form.dashboard_ids.includes(
                                            dashboard.id,
                                        )
                                    "
                                    :data-test="`metric-card-dashboard-${dashboard.id}`"
                                    @update:model-value="
                                        toggle(dashboard.id, $event === true)
                                    "
                                />
                                <span class="min-w-0 flex-1 truncate">{{
                                    dashboard.name
                                }}</span>
                                <span class="text-xs text-muted-foreground">
                                    {{ dashboard.cards }}
                                    {{
                                        dashboard.cards === 1 ? 'card' : 'cards'
                                    }}
                                </span>
                            </Label>
                        </li>
                    </ul>
                    <InputError :message="dashboardError" />

                    <Label for="metric-card-new-dashboard" class="sr-only">
                        New dashboard
                    </Label>
                    <Input
                        id="metric-card-new-dashboard"
                        v-model="form.new_dashboard"
                        data-test="metric-card-new-dashboard"
                        maxlength="120"
                        :placeholder="
                            dashboards.length > 0
                                ? 'Or name a new dashboard'
                                : 'Name your first dashboard'
                        "
                    />
                    <InputError :message="form.errors.new_dashboard" />
                </fieldset>

                <InputError :message="chartError" />

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button type="button" variant="outline">Cancel</Button>
                    </DialogClose>
                    <Button
                        type="submit"
                        data-test="metric-card-submit"
                        :disabled="form.processing"
                    >
                        {{ card ? 'Update card' : 'Save card' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
