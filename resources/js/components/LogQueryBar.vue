<script setup lang="ts">
import { Search } from '@lucide/vue';
import { computed, nextTick, ref, useId, watch } from 'vue';
import {
    applySuggestion,
    completionAt,
    LOG_QUERY_MAX_LENGTH,
    parseLogQuery,
    suggestionsFor,
} from '@/lib/logQuery';
import type { LogQuerySuggestion } from '@/lib/logQuery';
import { SEVERITY_DOT_CLASS, SEVERITY_TEXT_CLASS } from '@/lib/logs';
import { cn } from '@/lib/utils';
import type { SeverityLevel } from '@/types';

/**
 * The log viewer's query field: one line of text that colours what it
 * understood, completes fields, attribute keys and values, and underlines the
 * term that is wrong (the caller prints why).
 *
 * It edits a draft and emits `run`; nothing is searched while someone is still
 * typing. The colouring is a second copy of the text behind a transparent
 * input, so both have to share every metric that moves a character.
 */
const props = withDefaults(
    defineProps<{
        modelValue: string;
        services?: string[];
        attributeKeys?: string[];
        /** The values seen per attribute key, for the keys asked for so far. */
        attributeValues?: Record<string, string[]>;
        /** Show the query's error now, rather than once it is run. */
        showError?: boolean;
        /** The id of the element that says what is wrong. */
        describedBy?: string;
    }>(),
    {
        services: () => [],
        attributeKeys: () => [],
        attributeValues: () => ({}),
        showError: false,
        describedBy: undefined,
    },
);

const emit = defineEmits<{
    (event: 'update:modelValue', value: string): void;
    (event: 'run'): void;
    /** The list of attribute keys is wanted: the field was reached for. */
    (event: 'need-keys'): void;
    /** One key's values are wanted. */
    (event: 'need-values', key: string): void;
}>();

const input = ref<HTMLInputElement | null>(null);
const scroll = ref(0);
const caret = ref(0);
const open = ref(false);
/** The highlighted suggestion; -1 leaves Enter to run the query. */
const active = ref(-1);

const listId = useId();

const parsed = computed(() => parseLogQuery(props.modelValue));

const completion = computed(() =>
    open.value ? completionAt(props.modelValue, caret.value) : null,
);

/** An own key only: `@constructor:` must not read `Object.prototype`. */
const valuesFor = (key: string | null | undefined): string[] =>
    key && Object.hasOwn(props.attributeValues, key)
        ? props.attributeValues[key]
        : [];

const suggestions = computed<LogQuerySuggestion[]>(() =>
    completion.value
        ? suggestionsFor(completion.value, {
              services: props.services,
              attributeKeys: props.attributeKeys,
              attributeValues: valuesFor(completion.value.key),
          })
        : [],
);

const expanded = computed(() => suggestions.value.length > 0);

const error = computed(() => (props.showError ? parsed.value.error : null));

watch(suggestions, () => {
    active.value = -1;
});

watch(
    () => completion.value?.key,
    (key) => {
        if (key) {
            emit('need-values', key);
        }
    },
);

type Segment = { text: string; class?: string };

/** The text in runs: the field quiet on a chip, its value in ink. */
const segments = computed<Segment[]>(() => {
    const text = props.modelValue;
    const runs: Segment[] = [];
    let at = 0;

    for (const { term, start, end, valueStart } of parsed.value.tokens) {
        runs.push({ text: text.slice(at, start) });
        at = end;

        if (term.field === 'text') {
            runs.push({ text: text.slice(start, end) });

            continue;
        }

        const level =
            term.field === 'level' && term.values.length === 1
                ? (term.values[0].value as SeverityLevel)
                : null;

        runs.push(
            {
                text: text.slice(start, valueStart),
                class: 'rounded-l-sm bg-muted text-muted-foreground',
            },
            {
                text: text.slice(valueStart, end),
                class: cn(
                    'rounded-r-sm bg-muted',
                    level && SEVERITY_TEXT_CLASS[level],
                ),
            },
        );
    }

    if (error.value) {
        runs.push(
            { text: text.slice(at, error.value.start) },
            {
                text: text.slice(error.value.start, error.value.end),
                class: 'text-destructive underline decoration-wavy underline-offset-4',
            },
        );
        at = error.value.end;
    }

    runs.push({ text: text.slice(at) });

    return runs.filter((run) => run.text !== '');
});

/** Follow the caret and the field's own sideways scroll. */
function sync() {
    if (!input.value) {
        return;
    }

    caret.value = input.value.selectionStart ?? props.modelValue.length;
    scroll.value = input.value.scrollLeft;
}

// A chip, the legend or a row can replace the text from outside; the
// colouring behind the field has to follow the field's scroll after it.
watch(
    () => props.modelValue,
    () => void nextTick(sync),
);

function onInput() {
    open.value = true;
    emit('update:modelValue', input.value?.value ?? '');
    sync();
}

function onFocus() {
    emit('need-keys');
    sync();
}

function accept(suggestion: LogQuerySuggestion) {
    if (!completion.value) {
        return;
    }

    const next = applySuggestion(
        props.modelValue,
        completion.value,
        suggestion,
    );

    emit('update:modelValue', next.text);

    void nextTick(() => {
        input.value?.focus();
        input.value?.setSelectionRange(next.caret, next.caret);
        open.value = true;
        sync();
    });
}

function move(delta: 1 | -1) {
    const total = suggestions.value.length;
    // -1 is a stop of its own, so the arrows can walk back out to the text.
    active.value = ((active.value + 1 + delta + total + 1) % (total + 1)) - 1;

    void nextTick(() =>
        document
            .getElementById(`${listId}-${active.value}`)
            ?.scrollIntoView({ block: 'nearest' }),
    );
}

function onKeydown(event: KeyboardEvent) {
    // An input method is composing: its Enter and arrows are its own.
    if (event.isComposing) {
        return;
    }

    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();

        if (expanded.value) {
            move(event.key === 'ArrowDown' ? 1 : -1);
        } else {
            sync();
            open.value = true;
        }

        return;
    }

    const chosen = suggestions.value[active.value];

    if (chosen && (event.key === 'Enter' || event.key === 'Tab')) {
        event.preventDefault();
        accept(chosen);

        return;
    }

    if (event.key === 'Enter') {
        event.preventDefault();
        open.value = false;
        emit('run');

        return;
    }

    // Escape closes the list first; only then does the page's own Escape,
    // which leaves the field, get to hear it.
    if (event.key === 'Escape' && expanded.value) {
        event.preventDefault();
        event.stopPropagation();
        open.value = false;
    }
}

const TEXT_METRICS = 'font-mono text-sm leading-5 tracking-normal';
</script>

<template>
    <div class="relative flex min-w-0 flex-1 items-center">
        <Search
            class="pointer-events-none ml-3 size-4 shrink-0 text-muted-foreground"
            aria-hidden="true"
        />

        <div class="relative h-full min-w-0 flex-1">
            <div
                class="pointer-events-none absolute inset-x-2.5 inset-y-0 flex items-center overflow-hidden"
                aria-hidden="true"
            >
                <div
                    :class="cn('whitespace-pre text-foreground', TEXT_METRICS)"
                    :style="{ transform: `translateX(${-scroll}px)` }"
                    data-test="logs-query-highlight"
                >
                    <span
                        v-for="(segment, index) in segments"
                        :key="index"
                        :class="segment.class"
                        >{{ segment.text }}</span
                    >
                </div>
            </div>

            <input
                ref="input"
                :value="modelValue"
                type="text"
                role="combobox"
                aria-label="Search logs"
                aria-autocomplete="list"
                :aria-expanded="expanded"
                :aria-controls="listId"
                :aria-activedescendant="
                    active >= 0 ? `${listId}-${active}` : undefined
                "
                :aria-invalid="error !== null"
                :aria-describedby="error ? describedBy : undefined"
                :maxlength="LOG_QUERY_MAX_LENGTH"
                placeholder="Search logs, or filter with level:error @http.route:/checkout"
                autocomplete="off"
                autocapitalize="off"
                autocorrect="off"
                spellcheck="false"
                data-test="logs-search"
                :class="
                    cn(
                        'relative size-full bg-transparent px-2.5 text-transparent caret-foreground outline-none placeholder:font-sans placeholder:text-muted-foreground',
                        TEXT_METRICS,
                    )
                "
                @input="onInput"
                @keydown="onKeydown"
                @keyup="sync"
                @click="
                    open = true;
                    sync();
                "
                @select="sync"
                @scroll="sync"
                @focus="onFocus"
                @blur="open = false"
            />
        </div>

        <!--
          mousedown.prevent keeps the focus in the field, so a click on a
          suggestion is not preceded by the blur that would close the list.
        -->
        <ul
            v-show="expanded"
            :id="listId"
            role="listbox"
            aria-label="Suggestions"
            class="absolute top-full left-0 z-30 mt-1.5 max-h-80 w-full max-w-xl min-w-[min(20rem,80vw)] overflow-y-auto rounded-lg border bg-popover p-1 text-popover-foreground shadow-md"
            data-test="logs-query-suggestions"
            @mousedown.prevent
        >
            <li
                v-for="(suggestion, index) in suggestions"
                :id="`${listId}-${index}`"
                :key="suggestion.insert"
                role="option"
                :aria-selected="index === active"
                :class="
                    cn(
                        'flex cursor-default items-center gap-2 rounded-md px-3 py-1.5 text-sm',
                        index === active
                            ? 'bg-accent text-accent-foreground'
                            : 'hover:bg-muted/60',
                    )
                "
                @click="accept(suggestion)"
            >
                <span
                    v-if="suggestion.level"
                    :class="
                        cn(
                            'size-2 shrink-0 rounded-[2px]',
                            SEVERITY_DOT_CLASS[suggestion.level],
                        )
                    "
                    aria-hidden="true"
                />
                <span class="truncate font-mono text-xs">{{
                    suggestion.label
                }}</span>
                <span
                    v-if="suggestion.detail"
                    class="ml-auto shrink-0 text-xs text-muted-foreground"
                    >{{ suggestion.detail }}</span
                >
            </li>
        </ul>
    </div>
</template>
