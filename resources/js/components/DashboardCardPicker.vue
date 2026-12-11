<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { MetricLibraryCard } from '@/types';

/**
 * The team's saved cards, ticked when they are on this dashboard.
 *
 * Each tick is one (dashboard, card) pair and is saved as it is made: there
 * is nothing to submit. The page owns the request; `busy` holds the list
 * still while one is in flight.
 */
const props = defineProps<{
    open: boolean;
    dashboardId: number;
    cards: MetricLibraryCard[];
    /** The most cards one dashboard holds. */
    max: number;
    /** Where a new card is made: the explorer. */
    explorerHref: string;
    busy?: boolean;
}>();

const emit = defineEmits<{
    (event: 'update:open', value: boolean): void;
    (event: 'toggle', cardId: number, on: boolean): void;
}>();

const search = ref('');

const isOn = (card: MetricLibraryCard) =>
    card.dashboardIds.includes(props.dashboardId);

const full = computed(() => props.cards.filter(isOn).length >= props.max);

const shown = computed(() => {
    const needle = search.value.trim().toLowerCase();

    return needle === ''
        ? props.cards
        : props.cards.filter((card) =>
              `${card.name} ${card.metric}`.toLowerCase().includes(needle),
          );
});
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>Add cards</DialogTitle>
                <DialogDescription>
                    Tick a saved card to put it on this dashboard. Unticking
                    takes it off and keeps the card.
                </DialogDescription>
            </DialogHeader>

            <p
                v-if="cards.length === 0"
                class="text-sm text-muted-foreground"
                data-test="card-picker-empty"
            >
                No cards saved yet. Chart a metric in the explorer, then choose
                Add to dashboard.
            </p>

            <template v-else>
                <Input
                    v-if="cards.length > 8"
                    v-model="search"
                    type="search"
                    placeholder="Find a card…"
                    aria-label="Find a card"
                    data-test="card-picker-search"
                />
                <ul class="max-h-80 overflow-y-auto rounded-lg border">
                    <li
                        v-for="card in shown"
                        :key="card.id"
                        class="border-b border-border/60 last:border-b-0"
                    >
                        <Label
                            :for="`card-picker-${card.id}`"
                            class="flex cursor-pointer items-center gap-3 px-3 py-2.5 font-normal hover:bg-muted/50"
                        >
                            <Checkbox
                                :id="`card-picker-${card.id}`"
                                :model-value="isOn(card)"
                                :disabled="busy || (full && !isOn(card))"
                                :data-test="`card-picker-${card.id}`"
                                @update:model-value="
                                    emit('toggle', card.id, $event === true)
                                "
                            />
                            <span class="flex min-w-0 flex-1 flex-col gap-1">
                                <span class="truncate">{{ card.name }}</span>
                                <span
                                    class="truncate font-mono text-xs text-muted-foreground"
                                    >{{ card.metric }}</span
                                >
                            </span>
                        </Label>
                    </li>
                    <li
                        v-if="shown.length === 0"
                        class="px-3 py-2.5 text-sm text-muted-foreground"
                    >
                        No card matches.
                    </li>
                </ul>
                <p v-if="full" class="text-xs text-muted-foreground">
                    This dashboard holds {{ max }} cards, the most one can.
                </p>
            </template>

            <DialogFooter class="gap-2">
                <Button variant="outline" as-child>
                    <Link :href="explorerHref">New card in explorer</Link>
                </Button>
                <Button
                    type="button"
                    data-test="card-picker-done"
                    @click="emit('update:open', false)"
                >
                    Done
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
