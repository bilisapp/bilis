<script setup lang="ts">
import { CircleCheck, CircleDashed } from '@lucide/vue';
import { computed, ref } from 'vue';
import CopyableValue from '@/components/CopyableValue.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import type { StatusPageDomainSettings } from '@/types';

/**
 * A status page's own domain, from typing it to serving visitors
 * (specs/status-pages.md, "Custom domains"). It only reports what the server
 * found and emits what the person wants; the page does the requests.
 */
const props = withDefaults(
    defineProps<{
        domain: StatusPageDomainSettings;
        processing?: boolean;
        error?: string;
    }>(),
    { processing: false, error: undefined },
);

const emit = defineEmits<{
    save: [host: string];
    check: [];
    remove: [];
}>();

const host = ref('');

const current = computed(() => props.domain.current);

type Stage = 'waiting' | 'issuing' | 'live' | 'broken' | 'off';

const stage = computed<Stage>(() => {
    if (current.value?.problem === 'switched_off') {
        return 'off';
    }

    if (current.value?.failingSince) {
        return 'broken';
    }

    if (current.value?.liveAt) {
        return 'live';
    }

    return current.value?.verifiedAt ? 'issuing' : 'waiting';
});

const STAGE_LABEL: Record<Stage, string> = {
    waiting: 'Waiting for DNS',
    issuing: 'Getting certificate',
    live: 'Live',
    broken: 'DNS records missing',
    off: 'Switched off',
};

const explanation = computed(() => {
    const domain = current.value;

    if (!domain) {
        return '';
    }

    switch (stage.value) {
        case 'live':
            return 'Visitors of the Bilis address are sent here. Keep both DNS records in place.';
        case 'issuing':
            return 'Your DNS is right. The certificate usually takes a minute or two. If it takes much longer, check that a CAA record on your domain does not exclude letsencrypt.org.';
        case 'broken':
            return 'We can no longer find the records below. Visitors use the Bilis address until they are back, and after three days the domain is switched off.';
        case 'off':
            return 'The records below were missing or had changed. Restore them, then check again.';
    }

    if (!domain.checkedAt) {
        return 'Add these two records where you manage your DNS. We check every minute.';
    }

    switch (domain.problem) {
        case 'not_owned':
            return 'We cannot see the TXT record yet. New records can take a while to spread.';
        case 'not_pointing':
            return 'The TXT record is right, but the domain does not point to us yet. If you use Cloudflare, turn its proxy off for this record.';
        case 'taken':
            return 'Another status page already uses this domain. Remove it there first.';
        default:
            return 'We could not look up your DNS just now. We will try again.';
    }
});

const records = computed(() =>
    current.value && stage.value !== 'live'
        ? [
              {
                  type: 'CNAME',
                  name: current.value.host,
                  value: props.domain.target,
              },
              {
                  type: 'TXT',
                  name: current.value.recordName,
                  value: current.value.recordValue,
              },
          ]
        : [],
);
</script>

<template>
    <form
        v-if="!current"
        class="grid gap-2"
        data-test="status-page-domain-form"
        @submit.prevent="emit('save', host)"
    >
        <Label for="status-domain">Domain</Label>
        <div class="flex gap-2">
            <Input
                id="status-domain"
                v-model="host"
                autocomplete="off"
                autocapitalize="none"
                spellcheck="false"
                placeholder="status.example.com"
                class="flex-1 font-mono"
                data-test="status-page-domain-host"
            />
            <Button
                type="submit"
                variant="outline"
                :disabled="processing || host.trim() === ''"
                data-test="status-page-domain-save"
                >Add domain</Button
            >
        </div>
        <InputError :message="error" />
    </form>

    <div v-else class="grid gap-4" data-test="status-page-domain">
        <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
            <a
                v-if="stage === 'live'"
                :href="`https://${current.host}/`"
                target="_blank"
                rel="noopener"
                class="min-w-0 font-mono text-sm wrap-anywhere underline-offset-4 hover:underline"
                >{{ current.host }}</a
            >
            <span v-else class="min-w-0 font-mono text-sm wrap-anywhere">{{
                current.host
            }}</span>
            <span
                role="status"
                :class="
                    cn(
                        'inline-flex h-5 shrink-0 items-center gap-1.5 rounded-full px-2 text-[11px] font-medium whitespace-nowrap',
                        stage === 'live' && 'bg-muted text-foreground',
                        (stage === 'broken' || stage === 'off') &&
                            'bg-severity-warn/10 text-severity-warn',
                        (stage === 'waiting' || stage === 'issuing') &&
                            'text-muted-foreground ring-1 ring-border ring-inset',
                    )
                "
                :data-test="`status-page-domain-${stage}`"
            >
                <CircleCheck
                    v-if="stage === 'live'"
                    class="size-3"
                    aria-hidden="true"
                />
                <CircleDashed
                    v-else-if="stage === 'waiting' || stage === 'issuing'"
                    class="size-3"
                    aria-hidden="true"
                />
                <span
                    v-else
                    class="size-1.5 rounded-full bg-severity-warn"
                    aria-hidden="true"
                />
                {{ STAGE_LABEL[stage] }}
            </span>
            <div class="ml-auto flex gap-2">
                <Button
                    v-if="stage !== 'live'"
                    type="button"
                    size="sm"
                    variant="outline"
                    :disabled="processing"
                    data-test="status-page-domain-check"
                    @click="emit('check')"
                    >Check again</Button
                >
                <Button
                    type="button"
                    size="sm"
                    variant="ghost"
                    :disabled="processing"
                    data-test="status-page-domain-remove"
                    @click="emit('remove')"
                    >Remove</Button
                >
            </div>
        </div>

        <p class="text-sm text-muted-foreground">{{ explanation }}</p>

        <dl
            v-for="record in records"
            :key="record.type"
            class="grid gap-2 sm:grid-cols-[4rem_minmax(0,1fr)_minmax(0,1fr)] sm:items-end"
        >
            <div class="grid gap-1 sm:self-center sm:pt-5">
                <dt class="sr-only">Type</dt>
                <dd class="font-mono text-sm">{{ record.type }}</dd>
            </div>
            <div class="grid gap-1">
                <dt class="text-xs text-muted-foreground">Name</dt>
                <dd>
                    <CopyableValue
                        :value="record.name"
                        :label="`Copy ${record.type} name`"
                    />
                </dd>
            </div>
            <div class="grid gap-1">
                <dt class="text-xs text-muted-foreground">Value</dt>
                <dd>
                    <CopyableValue
                        :value="record.value"
                        :label="`Copy ${record.type} value`"
                    />
                </dd>
            </div>
        </dl>
        <InputError :message="error" />
    </div>
</template>
