<script setup lang="ts">
import { BellOff, CircleCheck, CircleDashed, CirclePause } from '@lucide/vue';
import { computed } from 'vue';
import { UPTIME_STATE_LABEL } from '@/lib/uptime';
import { cn } from '@/lib/utils';
import type { UptimeDisplayState } from '@/types';

/**
 * Where an uptime check stands, as a pill — `AlertStateBadge`'s twin.
 *
 * State is data (specs/uptime.md): down takes the severity-error token and
 * degraded severity-warn, both with a dot. Up is neutral chrome with a check
 * glyph — a healthy check is the expected case, not news, and gets no hue.
 * Unknown (not judged yet) and paused are quiet outlines, as is muted.
 * Colour never carries the meaning alone: every variant has its word.
 */
const props = withDefaults(
    defineProps<{
        state: UptimeDisplayState | 'muted';
        /** Overrides the word, e.g. "Muted until 18:00". */
        label?: string;
    }>(),
    { label: undefined },
);

const word = computed(
    () => props.label ?? { ...UPTIME_STATE_LABEL, muted: 'Muted' }[props.state],
);

const icon = computed(
    () =>
        ({
            up: CircleCheck,
            unknown: CircleDashed,
            paused: CirclePause,
            muted: BellOff,
        })[props.state as 'up' | 'unknown' | 'paused' | 'muted'] ?? null,
);
</script>

<template>
    <span
        :class="
            cn(
                'inline-flex h-5 shrink-0 items-center gap-1.5 rounded-full px-2 text-[11px] font-medium whitespace-nowrap',
                state === 'down' && 'bg-severity-error/10 text-severity-error',
                state === 'degraded' &&
                    'bg-severity-warn/10 text-severity-warn',
                state === 'up' && 'bg-muted text-foreground',
                (state === 'unknown' ||
                    state === 'paused' ||
                    state === 'muted') &&
                    'text-muted-foreground ring-1 ring-border ring-inset',
            )
        "
        :data-test="`uptime-state-${state}`"
    >
        <span
            v-if="state === 'down' || state === 'degraded'"
            :class="
                cn(
                    'size-1.5 rounded-full',
                    state === 'down' ? 'bg-severity-error' : 'bg-severity-warn',
                )
            "
            aria-hidden="true"
        />
        <component
            :is="icon"
            v-else-if="icon"
            class="size-3"
            aria-hidden="true"
        />
        {{ word }}
    </span>
</template>
