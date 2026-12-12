import { ref, watch } from 'vue';
import type { Ref } from 'vue';
import { attributes as logsAttributes } from '@/routes/logs';

export type LogAttributesScope = {
    teamSlug: string;
    project: string | null;
    from: string;
    to: string;
};

export type UseLogAttributesReturn = {
    keys: Ref<string[]>;
    values: Ref<Record<string, string[]>>;
    loadKeys: () => void;
    loadValues: (key: string) => void;
};

/**
 * What the query bar can complete, asked for when it is first reached for.
 *
 * Each list is fetched once per team, project and window, and every list is
 * emptied when that scope changes, so nothing from another scope is offered.
 * A failed request leaves its list empty and is asked again next time: the
 * query runs without it.
 */
export function useLogAttributes(
    scope: () => LogAttributesScope,
): UseLogAttributesReturn {
    const keys = ref<string[]>([]);
    const values = ref<Record<string, string[]>>({});

    /** The lists asked for in this scope; '' stands for the keys. */
    let asked = new Set<string>();

    watch(
        () => {
            const { teamSlug, project, from, to } = scope();

            return [teamSlug, project, from, to].join('|');
        },
        () => {
            asked = new Set();
            keys.value = [];
            values.value = {};
        },
    );

    async function load(key: string, store: (items: string[]) => void) {
        if (asked.has(key)) {
            return;
        }

        // A response for a scope that has since changed is dropped with its set.
        const current = asked;
        current.add(key);

        const { teamSlug, project, from, to } = scope();

        try {
            const response = await fetch(
                logsAttributes(teamSlug, {
                    query: {
                        from,
                        to,
                        ...(project ? { project } : {}),
                        ...(key ? { key } : {}),
                    },
                }).url,
                { headers: { Accept: 'application/json' } },
            );

            if (!response.ok) {
                throw new Error(`Completion answered ${response.status}`);
            }

            const { items } = (await response.json()) as { items: string[] };

            if (current === asked) {
                store(items);
            }
        } catch {
            current.delete(key);
        }
    }

    return {
        keys,
        values,
        loadKeys: () =>
            void load('', (items) => {
                keys.value = items;
            }),
        loadValues: (key) =>
            void load(key, (items) => {
                values.value = { ...values.value, [key]: items };
            }),
    };
}
