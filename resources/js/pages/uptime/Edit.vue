<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { Plus, X } from '@lucide/vue';
import { computed } from 'vue';
import FilterSelect from '@/components/FilterSelect.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import PageSection from '@/components/PageSection.vue';
import SegmentedControl from '@/components/SegmentedControl.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    formatDuration,
    isSizeValidation,
    UPTIME_VALIDATION_LABEL,
} from '@/lib/uptime';
import { cn } from '@/lib/utils';
import {
    index as uptimeIndex,
    show as uptimeShow,
    store as uptimeStore,
    update as uptimeUpdate,
} from '@/routes/uptime';
import type {
    Team,
    UptimeCheckEditing,
    UptimeCheckForm,
    UptimeProjectRef,
    UptimeValidationType,
} from '@/types';

/**
 * The uptime check editor, for a new check (`check` is null) and an existing
 * one. Header values never come back from the server: on an edit the stored
 * names arrive with blank values, and a blank value saves as "keep what is
 * stored" (`SaveUptimeCheckRequest::headers()`).
 */
const props = defineProps<{
    check: UptimeCheckEditing | null;
    projects: UptimeProjectRef[];
    methods: string[];
    intervals: number[];
    validationTypes: UptimeValidationType[];
    defaults: { projectId: number | null };
}>();

defineOptions({
    layout: (layoutProps: {
        currentTeam?: Team | null;
        check?: UptimeCheckEditing | null;
    }) => ({
        breadcrumbs: [
            {
                title: 'Uptime',
                href: layoutProps.currentTeam
                    ? uptimeIndex(layoutProps.currentTeam.slug)
                    : '/',
            },
            ...(layoutProps.check && layoutProps.currentTeam
                ? [
                      {
                          title: layoutProps.check.name,
                          href: uptimeShow([
                              layoutProps.currentTeam.slug,
                              layoutProps.check.id,
                          ]).url,
                      },
                      { title: 'Edit', href: '#' },
                  ]
                : [{ title: 'New check', href: '#' }]),
        ],
    }),
});

const MAX_HEADERS = 20;
const MAX_VALIDATIONS = 10;

const page = usePage();

const teamSlug = computed(() => page.props.currentTeam?.slug ?? '');

/** Names already stored, lower-cased: a blank value under one keeps it. */
const storedHeaderNames = computed(
    () =>
        new Set(
            (props.check?.headerNames ?? []).map((name) => name.toLowerCase()),
        ),
);

const form = useForm<UptimeCheckForm>({
    project_id: props.check?.projectId ?? props.defaults.projectId,
    name: props.check?.name ?? '',
    url: props.check?.url ?? 'https://',
    method: props.check?.method ?? 'GET',
    headers: (props.check?.headerNames ?? []).map((name) => ({
        name,
        value: '',
    })),
    body: props.check?.body ?? '',
    validations: (props.check?.validations ?? []).map((validation) => ({
        type: validation.type,
        value: validation.value,
        path: validation.path ?? '',
    })),
    interval: props.check?.interval ?? props.intervals[0] ?? 60,
    follow_redirects: props.check?.followRedirects ?? true,
});

const projectOptions = computed(() =>
    props.projects.map((project) => ({
        value: String(project.id),
        label: project.name,
    })),
);

const methodOptions = computed(() =>
    props.methods.map((method) => ({ value: method, label: method })),
);

const validationOptions = computed(() =>
    props.validationTypes.map((type) => ({
        value: type,
        label: UPTIME_VALIDATION_LABEL[type] ?? type,
    })),
);

const intervalOptions = computed(() =>
    props.intervals.map((seconds) => ({
        value: String(seconds),
        label: formatDuration(seconds),
    })),
);

const sendsBody = computed(() => !['GET', 'HEAD'].includes(form.method));

/** Nested errors arrive keyed by path: `headers.0.name`, `validations.1.path`. */
function errorFor(key: string): string | undefined {
    return (form.errors as Record<string, string | undefined>)[key];
}

function addHeader() {
    if (form.headers.length < MAX_HEADERS) {
        form.headers = [...form.headers, { name: '', value: '' }];
    }
}

function removeHeader(index: number) {
    form.headers = form.headers.filter((_, position) => position !== index);
}

function isStoredHeader(name: string): boolean {
    return storedHeaderNames.value.has(name.trim().toLowerCase());
}

function addValidation() {
    if (form.validations.length < MAX_VALIDATIONS) {
        form.validations = [
            ...form.validations,
            {
                type: props.validationTypes[0] ?? 'contains',
                value: '',
                path: '',
            },
        ];
    }
}

function removeValidation(index: number) {
    form.validations = form.validations.filter(
        (_, position) => position !== index,
    );
}

function setValidationType(index: number, type: string | null) {
    if (type === null) {
        return;
    }

    form.validations = form.validations.map((validation, position) =>
        position === index
            ? { ...validation, type: type as UptimeValidationType }
            : validation,
    );
}

function valuePlaceholder(type: UptimeValidationType): string {
    if (isSizeValidation(type)) {
        return '1024';
    }

    if (type === 'regex') {
        return '"status":\\s*"ok"';
    }

    return type === 'json_path' ? 'ok' : 'healthy';
}

function submit() {
    form.transform((data) => ({
        ...data,
        body: sendsBody.value ? data.body : '',
        headers: data.headers.filter(
            (header) => header.name.trim() !== '' || header.value !== '',
        ),
        validations: data.validations.map((validation) =>
            validation.type === 'json_path'
                ? validation
                : { type: validation.type, value: validation.value },
        ),
    }));

    if (props.check) {
        form.put(uptimeUpdate([teamSlug.value, props.check.id]).url, {
            preserveScroll: true,
        });
    } else {
        form.post(uptimeStore(teamSlug.value).url, { preserveScroll: true });
    }
}

const TEXTAREA =
    'min-h-28 w-full rounded-md border border-input bg-transparent px-3 py-2 font-mono text-sm shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30';
</script>

<template>
    <Head :title="check ? `Edit ${check.name}` : 'New uptime check'" />

    <form
        class="flex flex-1 flex-col pb-16"
        data-test="uptime-check-form"
        @submit.prevent="submit"
    >
        <PageHeader :title="check ? check.name : 'New uptime check'">
            <p>
                Requested from every probe region; down when the configured
                number of regions fail it.
            </p>

            <template #actions>
                <Button variant="ghost" as-child>
                    <Link
                        :href="
                            check
                                ? uptimeShow([teamSlug, check.id]).url
                                : uptimeIndex(teamSlug).url
                        "
                        >Cancel</Link
                    >
                </Button>
                <Button
                    type="submit"
                    :disabled="form.processing"
                    data-test="uptime-check-save"
                >
                    {{ check ? 'Save check' : 'Create check' }}
                </Button>
            </template>
        </PageHeader>

        <PageSection title="What to request" class="pt-2">
            <div class="grid max-w-3xl gap-6">
                <div class="grid gap-2 sm:grid-cols-2 sm:gap-6">
                    <div class="grid content-start gap-2">
                        <Label for="uptime-name">Name</Label>
                        <Input
                            id="uptime-name"
                            v-model="form.name"
                            autocomplete="off"
                            placeholder="Checkout API"
                            data-test="uptime-check-name"
                        />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="uptime-project">Project</Label>
                        <FilterSelect
                            id="uptime-project"
                            label="Project"
                            :model-value="
                                form.project_id !== null
                                    ? String(form.project_id)
                                    : null
                            "
                            :options="projectOptions"
                            data-test="uptime-check-project"
                            @update:model-value="
                                form.project_id =
                                    $event !== null ? Number($event) : null
                            "
                        />
                        <InputError :message="form.errors.project_id" />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="uptime-url">URL</Label>
                    <div class="flex gap-2">
                        <FilterSelect
                            label="Method"
                            :model-value="form.method"
                            :options="methodOptions"
                            data-test="uptime-check-method"
                            @update:model-value="
                                form.method = $event ?? form.method
                            "
                        />
                        <Input
                            id="uptime-url"
                            v-model="form.url"
                            type="url"
                            inputmode="url"
                            autocomplete="off"
                            spellcheck="false"
                            class="font-mono"
                            placeholder="https://api.acme.dev/health"
                            data-test="uptime-check-url"
                        />
                    </div>
                    <InputError :message="form.errors.method" />
                    <InputError :message="form.errors.url" />
                </div>

                <div class="grid gap-2">
                    <Label>Headers</Label>
                    <p class="text-xs text-muted-foreground">
                        Sent with every request — an
                        <span class="font-mono">Authorization</span> token, say.
                        Values are stored encrypted and never shown again.
                    </p>
                    <div
                        v-for="(header, index) in form.headers"
                        :key="index"
                        class="grid gap-1"
                        :data-test="`uptime-check-header-${index}`"
                    >
                        <div class="flex items-center gap-2">
                            <Input
                                v-model="header.name"
                                autocomplete="off"
                                spellcheck="false"
                                class="w-2/5 font-mono"
                                placeholder="Authorization"
                                :aria-label="`Header ${index + 1} name`"
                            />
                            <Input
                                v-model="header.value"
                                autocomplete="off"
                                spellcheck="false"
                                class="flex-1 font-mono"
                                :placeholder="
                                    check && isStoredHeader(header.name)
                                        ? 'Stored — leave blank to keep'
                                        : 'Bearer …'
                                "
                                :aria-label="`Header ${index + 1} value`"
                            />
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="size-9 shrink-0 text-muted-foreground"
                                :aria-label="`Remove header ${index + 1}`"
                                @click="removeHeader(index)"
                            >
                                <X class="size-4" />
                            </Button>
                        </div>
                        <InputError
                            :message="errorFor(`headers.${index}.name`)"
                        />
                        <InputError
                            :message="errorFor(`headers.${index}.value`)"
                        />
                    </div>
                    <InputError :message="form.errors.headers" />
                    <Button
                        v-if="form.headers.length < MAX_HEADERS"
                        type="button"
                        variant="outline"
                        size="sm"
                        class="justify-self-start"
                        data-test="uptime-check-add-header"
                        @click="addHeader"
                    >
                        <Plus class="size-4" /> Add header
                    </Button>
                </div>

                <div v-if="sendsBody" class="grid gap-2">
                    <Label for="uptime-body">Body</Label>
                    <textarea
                        id="uptime-body"
                        v-model="form.body"
                        :class="TEXTAREA"
                        spellcheck="false"
                        placeholder='{"ping": true}'
                        data-test="uptime-check-body"
                    />
                    <InputError :message="form.errors.body" />
                </div>

                <label class="flex items-center gap-2 text-sm">
                    <Checkbox
                        :model-value="form.follow_redirects"
                        data-test="uptime-check-follow-redirects"
                        @update:model-value="
                            form.follow_redirects = $event === true
                        "
                    />
                    Follow redirects
                </label>
                <InputError :message="form.errors.follow_redirects" />
            </div>
        </PageSection>

        <PageSection
            title="When it counts as up"
            description="Always a 2xx or 3xx status. Add assertions on the body to catch an error page served with 200."
        >
            <div class="mt-4 grid max-w-3xl gap-3">
                <div
                    v-for="(validation, index) in form.validations"
                    :key="index"
                    class="grid gap-1"
                    :data-test="`uptime-check-validation-${index}`"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <FilterSelect
                            label="Assert"
                            :model-value="validation.type"
                            :options="validationOptions"
                            @update:model-value="
                                setValidationType(index, $event)
                            "
                        />
                        <Input
                            v-if="validation.type === 'json_path'"
                            v-model="validation.path"
                            autocomplete="off"
                            spellcheck="false"
                            class="w-40 font-mono"
                            placeholder="$.status"
                            :aria-label="`Assertion ${index + 1} path`"
                        />
                        <Input
                            v-model="validation.value"
                            autocomplete="off"
                            spellcheck="false"
                            :type="
                                isSizeValidation(validation.type)
                                    ? 'number'
                                    : 'text'
                            "
                            :min="
                                isSizeValidation(validation.type)
                                    ? 0
                                    : undefined
                            "
                            :inputmode="
                                isSizeValidation(validation.type)
                                    ? 'numeric'
                                    : undefined
                            "
                            :class="
                                cn(
                                    'min-w-40 flex-1 font-mono',
                                    isSizeValidation(validation.type) &&
                                        'max-w-40',
                                )
                            "
                            :placeholder="valuePlaceholder(validation.type)"
                            :aria-label="`Assertion ${index + 1} value`"
                        />
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="size-9 shrink-0 text-muted-foreground"
                            :aria-label="`Remove assertion ${index + 1}`"
                            @click="removeValidation(index)"
                        >
                            <X class="size-4" />
                        </Button>
                    </div>
                    <InputError
                        :message="errorFor(`validations.${index}.type`)"
                    />
                    <InputError
                        :message="errorFor(`validations.${index}.path`)"
                    />
                    <InputError
                        :message="errorFor(`validations.${index}.value`)"
                    />
                </div>
                <InputError :message="form.errors.validations" />
                <Button
                    v-if="form.validations.length < MAX_VALIDATIONS"
                    type="button"
                    variant="outline"
                    size="sm"
                    class="justify-self-start"
                    data-test="uptime-check-add-validation"
                    @click="addValidation"
                >
                    <Plus class="size-4" /> Add assertion
                </Button>
            </div>
        </PageSection>

        <PageSection title="How often">
            <div class="mt-4 grid max-w-3xl gap-2">
                <SegmentedControl
                    :model-value="String(form.interval)"
                    :options="intervalOptions"
                    aria-label="Interval"
                    data-test-prefix="uptime-check-interval"
                    @update:model-value="form.interval = Number($event)"
                />
                <InputError :message="form.errors.interval" />
            </div>
        </PageSection>
    </form>
</template>
