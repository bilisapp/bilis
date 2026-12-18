<script setup lang="ts">
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { show as docsShow } from '@/routes/docs';

defineProps<{ open: boolean }>();

const emit = defineEmits<{
    (event: 'update:open', value: boolean): void;
    /** An example was picked: put it in the query. */
    (event: 'example', term: string): void;
}>();

const docsHref = docsShow({ section: 'reference', page: 'log-search' }).url;

/** The language by example; the docs page is the full account. `lib/logQuery.ts` is the grammar. */
const EXAMPLES: { term: string; means: string }[] = [
    { term: 'timeout', means: 'The word, in any case' },
    { term: '"connection refused"', means: 'The exact phrase' },
    { term: 'time*', means: 'Part of a word' },
    { term: 'service:api,worker', means: 'Either service' },
    { term: 'level:>=warn', means: 'Warnings and worse' },
    { term: '@http.route:/checkout', means: 'An attribute, exactly' },
    { term: '@http.status_code:>=500', means: 'An attribute, as a number' },
    { term: '@user.id:*', means: 'Any line that has the attribute' },
    { term: '-@http.route:/health*', means: 'Everything except these' },
];

function pick(term: string) {
    emit('example', term);
    emit('update:open', false);
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-lg" data-test="logs-query-syntax">
            <DialogHeader>
                <DialogTitle>Query syntax</DialogTitle>
                <DialogDescription>
                    Terms are separated by spaces and a line has to match all of
                    them. Pick an example to add it to your query.
                </DialogDescription>
            </DialogHeader>

            <ul class="-mx-3 grid">
                <li v-for="example in EXAMPLES" :key="example.term">
                    <button
                        type="button"
                        class="flex w-full items-baseline justify-between gap-4 rounded-md px-3 py-1.5 text-left outline-none hover:bg-muted focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        @click="pick(example.term)"
                    >
                        <code class="font-mono text-xs">{{
                            example.term
                        }}</code>
                        <span class="text-right text-xs text-muted-foreground">
                            {{ example.means }}
                        </span>
                    </button>
                </li>
            </ul>

            <a
                :href="docsHref"
                target="_blank"
                rel="noopener"
                class="text-sm text-muted-foreground underline underline-offset-4 hover:text-foreground"
                data-test="logs-query-docs"
                >Read the full guide</a
            >
        </DialogContent>
    </Dialog>
</template>
