<script setup lang="ts">
import { Check, Copy } from '@lucide/vue';
import { useClipboard } from '@vueuse/core';

/**
 * A multi-line block of configuration with a copy button in its corner — the
 * multi-line sibling of CopyableValue, for env files and config excerpts.
 */
const props = withDefaults(
    defineProps<{
        value: string;
        /** What the copy button announces. */
        label?: string;
    }>(),
    { label: 'Copy snippet' },
);

// navigator.clipboard needs a secure context; self-hosted installs often run
// plain http, so fall back to the legacy execCommand path there.
const { copy, copied } = useClipboard({ copiedDuring: 1_500, legacy: true });
</script>

<template>
    <div
        class="relative overflow-hidden rounded-lg border bg-muted/40"
        data-test="copyable-snippet"
    >
        <pre
            class="overflow-x-auto p-4 pr-14 font-mono text-xs leading-relaxed text-foreground"
        ><code>{{ props.value }}</code></pre>

        <button
            type="button"
            class="absolute top-2 right-2 rounded-md border border-input bg-card p-2 text-muted-foreground transition-colors hover:text-foreground"
            data-test="copyable-snippet-copy"
            :aria-label="copied ? 'Copied' : props.label"
            @click="copy(props.value)"
        >
            <Check v-if="copied" class="size-4 text-foreground" />
            <Copy v-else class="size-4" />
        </button>
    </div>
</template>
