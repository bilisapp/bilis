<script setup lang="ts">
import { Head, Link, router, useForm, usePage, usePoll } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, ArrowUpRight, Trash2, X } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.vue';
import FilterSelect from '@/components/FilterSelect.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import PageSection from '@/components/PageSection.vue';
import StatusPageDomainCard from '@/components/StatusPageDomainCard.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatLocalTime } from '@/lib/uptime';
import {
    destroy as statusPageDestroy,
    index as statusPagesIndex,
    preview as statusPagePreview,
    store as statusPageStore,
    update as statusPageUpdate,
} from '@/routes/status-pages';
import {
    check as domainCheck,
    destroy as domainDestroy,
    store as domainStore,
} from '@/routes/status-pages/domain';
import {
    destroy as updateDestroy,
    store as updateStore,
} from '@/routes/status-pages/updates';
import { index as uptimeIndex } from '@/routes/uptime';
import type {
    StatusPageAvailableCheck,
    StatusPageDomainSettings,
    StatusPageEditing,
    StatusPageForm,
    StatusPageOutage,
    Team,
} from '@/types';

/**
 * A status page's editor: what is on it, its address, and — once it exists —
 * what the team writes about each outage (specs/status-pages.md).
 */
const props = defineProps<{
    page: StatusPageEditing | null;
    domain: StatusPageDomainSettings | null;
    defaults: { name: string; slug: string } | null;
    outages: StatusPageOutage[];
    availableChecks: StatusPageAvailableCheck[];
    maxChecks: number;
    publicBase: string;
}>();

defineOptions({
    layout: (layoutProps: {
        currentTeam?: Team | null;
        page?: StatusPageEditing | null;
    }) => ({
        breadcrumbs: [
            {
                title: 'Uptime',
                href: layoutProps.currentTeam
                    ? uptimeIndex(layoutProps.currentTeam.slug)
                    : '/',
            },
            {
                title: 'Status pages',
                href: layoutProps.currentTeam
                    ? statusPagesIndex(layoutProps.currentTeam.slug)
                    : '/',
            },
            {
                title: layoutProps.page?.name ?? 'New status page',
                href: '#',
            },
        ],
    }),
});

const inertiaPage = usePage();

const teamSlug = computed(() => inertiaPage.props.currentTeam?.slug ?? '');

const form = useForm<StatusPageForm>({
    name: props.page?.name ?? props.defaults?.name ?? '',
    slug: props.page?.slug ?? props.defaults?.slug ?? '',
    homepage_url: props.page?.homepageUrl ?? '',
    published: props.page?.published ?? false,
    show_response_times: props.page?.showResponseTimes ?? true,
    checks: (props.page?.checks ?? []).map((check) => ({ ...check })),
});

const checkById = computed(
    () => new Map(props.availableChecks.map((check) => [check.id, check])),
);

const addable = computed(() => {
    const chosen = new Set(form.checks.map((check) => check.id));

    return props.availableChecks
        .filter((check) => !chosen.has(check.id))
        .map((check) => ({
            value: String(check.id),
            label: `${check.name} · ${check.project}`,
        }));
});

/** Nested errors arrive keyed by path: `checks.0.name`. */
function errorFor(key: string): string | undefined {
    return (form.errors as Record<string, string | undefined>)[key];
}

function addCheck(value: string | null) {
    const check = value !== null ? checkById.value.get(Number(value)) : null;

    if (check) {
        form.checks = [...form.checks, { id: check.id, name: check.name }];
    }
}

function removeCheck(index: number) {
    form.checks = form.checks.filter((_, position) => position !== index);
}

function moveCheck(index: number, by: -1 | 1) {
    const checks = [...form.checks];
    const [moved] = checks.splice(index, 1);

    if (moved) {
        checks.splice(index + by, 0, moved);
        form.checks = checks;
    }
}

function submit() {
    if (props.page) {
        form.put(statusPageUpdate([teamSlug.value, props.page.id]).url, {
            preserveScroll: true,
        });
    } else {
        form.post(statusPageStore(teamSlug.value).url, {
            preserveScroll: true,
        });
    }
}

/* Writing about an outage. */
const updateForm = useForm<{
    uptime_incident_id: number | null;
    author: string;
    body: string;
}>({ uptime_incident_id: null, author: '', body: '' });

function writeOn(outage: StatusPageOutage) {
    updateForm.clearErrors();
    updateForm.uptime_incident_id = outage.id;
    updateForm.body = '';
}

function postUpdate() {
    if (!props.page) {
        return;
    }

    updateForm.post(updateStore([teamSlug.value, props.page.id]).url, {
        preserveScroll: true,
        onSuccess: () => {
            updateForm.uptime_incident_id = null;
            updateForm.body = '';
        },
    });
}

/* The page's own domain. */
const domainPending = ref(false);
const domainError = ref<string>();
const removingDomain = ref(false);

const domainVisit = {
    preserveScroll: true,
    onStart: () => {
        domainPending.value = true;
        domainError.value = undefined;
    },
    onError: (errors: Record<string, string>) =>
        (domainError.value = Object.values(errors)[0]),
    onFinish: () => (domainPending.value = false),
};

function saveDomain(host: string) {
    if (props.page) {
        router.put(
            domainStore([teamSlug.value, props.page.id]).url,
            { host },
            domainVisit,
        );
    }
}

function checkDomain() {
    if (props.page) {
        router.post(
            domainCheck([teamSlug.value, props.page.id]).url,
            {},
            domainVisit,
        );
    }
}

function removeDomain() {
    if (props.page) {
        router.delete(domainDestroy([teamSlug.value, props.page.id]).url, {
            ...domainVisit,
            onSuccess: () => (removingDomain.value = false),
        });
    }
}

/** The scheduler moves a new domain along; follow it until it is live. */
const { start: followDomain, stop: leaveDomain } = usePoll(
    10_000,
    { only: ['domain', 'page'] },
    { autoStart: false },
);

watch(
    () => {
        const current = props.domain?.current;

        return !!current && !current.liveAt && current.nextCheckAt !== null;
    },
    (settingUp) => (settingUp ? followDomain() : leaveDomain()),
    { immediate: true },
);

const deletingUpdate = ref<number | null>(null);
const deletingPage = ref(false);
const deletePending = ref(false);

const deleteVisit = {
    preserveScroll: true,
    onStart: () => (deletePending.value = true),
    onFinish: () => (deletePending.value = false),
};

function deleteUpdate() {
    if (props.page && deletingUpdate.value !== null) {
        router.delete(
            updateDestroy([teamSlug.value, props.page.id, deletingUpdate.value])
                .url,
            { ...deleteVisit, onSuccess: () => (deletingUpdate.value = null) },
        );
    }
}

function deletePage() {
    if (props.page) {
        router.delete(
            statusPageDestroy([teamSlug.value, props.page.id]).url,
            deleteVisit,
        );
    }
}

const TEXTAREA =
    'min-h-28 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30';
</script>

<template>
    <Head :title="page ? `${page.name} status page` : 'New status page'" />

    <div class="flex flex-1 flex-col pb-16">
        <PageHeader :title="page ? page.name : 'New status page'">
            <p v-if="page?.published">
                Public at
                <a
                    :href="page.publicUrl"
                    target="_blank"
                    rel="noopener"
                    class="font-mono text-foreground underline-offset-4 hover:underline"
                    data-test="status-page-public-url"
                    >{{ page.publicUrl }}</a
                >
            </p>
            <p v-else>Only your team can see this page until you publish it</p>

            <template #actions>
                <Button v-if="page" variant="outline" as-child>
                    <a
                        :href="statusPagePreview([teamSlug, page.id]).url"
                        target="_blank"
                        rel="noopener"
                        >Preview <ArrowUpRight
                    /></a>
                </Button>
                <Button v-else variant="ghost" as-child>
                    <Link :href="statusPagesIndex(teamSlug).url">Cancel</Link>
                </Button>
                <Button
                    type="submit"
                    form="status-page-form"
                    :disabled="form.processing"
                    data-test="status-page-save"
                >
                    {{ page ? 'Save page' : 'Create page' }}
                </Button>
            </template>
        </PageHeader>

        <PageSection
            v-if="page && outages.length"
            title="Outages"
            description="Tell visitors what happened. An update appears on the page as soon as you post it."
            class="pt-2"
            data-test="status-page-outages"
        >
            <ul class="max-w-3xl">
                <li
                    v-for="outage in outages"
                    :key="outage.id"
                    class="border-b py-4"
                >
                    <div class="flex items-start gap-4">
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium">
                                {{ outage.title }}
                            </p>
                            <p
                                class="text-xs text-muted-foreground"
                                :title="formatLocalTime(outage.startedAt).utc"
                            >
                                {{ formatLocalTime(outage.startedAt).local }} ·
                                <span
                                    v-if="outage.endedAt === null"
                                    class="font-medium text-severity-error"
                                    >down for {{ outage.duration }}</span
                                >
                                <template v-else>{{
                                    outage.duration
                                }}</template>
                            </p>
                        </div>
                        <Button
                            v-if="updateForm.uptime_incident_id !== outage.id"
                            type="button"
                            variant="outline"
                            size="sm"
                            data-test="status-page-write-update"
                            @click="writeOn(outage)"
                            >Write update</Button
                        >
                    </div>

                    <form
                        v-if="updateForm.uptime_incident_id === outage.id"
                        class="mt-4 grid gap-4"
                        @submit.prevent="postUpdate"
                    >
                        <div class="grid gap-2">
                            <Label for="update-body">Update</Label>
                            <textarea
                                id="update-body"
                                v-model="updateForm.body"
                                :class="TEXTAREA"
                                maxlength="2000"
                                placeholder="What is wrong, what you are doing about it, and when you will write again."
                                data-test="status-page-update-body"
                            />
                            <InputError :message="updateForm.errors.body" />
                            <InputError
                                :message="updateForm.errors.uptime_incident_id"
                            />
                        </div>
                        <div class="grid max-w-sm gap-2">
                            <Label for="update-author"
                                >Signed by (optional, public)</Label
                            >
                            <Input
                                id="update-author"
                                v-model="updateForm.author"
                                autocomplete="off"
                                maxlength="80"
                                placeholder="Mara, platform team"
                            />
                            <InputError :message="updateForm.errors.author" />
                        </div>
                        <div class="flex gap-2">
                            <Button
                                type="submit"
                                size="sm"
                                :disabled="updateForm.processing"
                                data-test="status-page-post-update"
                                >Post update</Button
                            >
                            <Button
                                type="button"
                                size="sm"
                                variant="ghost"
                                @click="updateForm.uptime_incident_id = null"
                                >Cancel</Button
                            >
                        </div>
                    </form>

                    <ul v-if="outage.updates.length" class="mt-3 grid gap-3">
                        <li
                            v-for="update in outage.updates"
                            :key="update.id"
                            class="flex items-start gap-4 text-sm"
                        >
                            <div class="min-w-0 flex-1">
                                <p class="wrap-anywhere whitespace-pre-line">
                                    {{ update.body }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    <template v-if="update.author"
                                        >{{ update.author }} ·
                                    </template>
                                    {{ formatLocalTime(update.at).local }}
                                </p>
                            </div>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="size-8 shrink-0 text-muted-foreground"
                                aria-label="Delete update"
                                @click="deletingUpdate = update.id"
                            >
                                <Trash2 class="size-4" />
                            </Button>
                        </li>
                    </ul>
                </li>
            </ul>
        </PageSection>

        <form
            id="status-page-form"
            data-test="status-page-form"
            @submit.prevent="submit"
        >
            <PageSection
                title="Services"
                description="The uptime checks on the page. Visitors see the name you give here, never the check's own name or URL."
                :class="page && outages.length ? undefined : 'pt-2'"
            >
                <div class="mt-4 grid max-w-3xl gap-3">
                    <div
                        v-for="(check, index) in form.checks"
                        :key="check.id"
                        class="grid gap-1"
                        data-test="status-page-check"
                    >
                        <div class="flex items-center gap-1">
                            <Input
                                v-model="check.name"
                                autocomplete="off"
                                maxlength="80"
                                class="flex-1"
                                :aria-label="`Public name of service ${index + 1}`"
                            />
                            <span
                                class="hidden w-48 truncate px-3 font-mono text-xs text-muted-foreground sm:block"
                                >{{ checkById.get(check.id)?.host }}</span
                            >
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="size-9 text-muted-foreground"
                                :disabled="index === 0"
                                :aria-label="`Move ${check.name} up`"
                                @click="moveCheck(index, -1)"
                                ><ArrowUp class="size-4"
                            /></Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="size-9 text-muted-foreground"
                                :disabled="index === form.checks.length - 1"
                                :aria-label="`Move ${check.name} down`"
                                @click="moveCheck(index, 1)"
                                ><ArrowDown class="size-4"
                            /></Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="size-9 text-muted-foreground"
                                :aria-label="`Remove ${check.name}`"
                                @click="removeCheck(index)"
                                ><X class="size-4"
                            /></Button>
                        </div>
                        <InputError
                            :message="
                                errorFor(`checks.${index}.name`) ??
                                errorFor(`checks.${index}.id`)
                            "
                        />
                    </div>
                    <InputError :message="form.errors.checks" />
                    <p
                        v-if="availableChecks.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        There are no uptime checks to show yet.
                        <Link
                            :href="uptimeIndex(teamSlug).url"
                            class="underline underline-offset-4 hover:text-foreground"
                            >Create one first</Link
                        >.
                    </p>
                    <div
                        v-else-if="
                            addable.length && form.checks.length < maxChecks
                        "
                    >
                        <FilterSelect
                            label="Add a service"
                            all-short="Choose"
                            :model-value="null"
                            :options="addable"
                            data-test="status-page-add-check"
                            @update:model-value="addCheck"
                        />
                    </div>
                </div>
            </PageSection>

            <PageSection title="Page">
                <div
                    class="mt-4 grid max-w-3xl grid-cols-[minmax(0,1fr)] gap-6"
                >
                    <div class="grid gap-2">
                        <Label for="status-name">Name</Label>
                        <Input
                            id="status-name"
                            v-model="form.name"
                            autocomplete="off"
                            maxlength="80"
                            data-test="status-page-name"
                        />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div class="grid grid-cols-[minmax(0,1fr)] gap-2">
                        <Label for="status-slug">Address</Label>
                        <div class="flex items-center gap-2">
                            <span
                                class="min-w-0 truncate font-mono text-sm text-muted-foreground"
                                >{{ publicBase }}</span
                            >
                            <Input
                                id="status-slug"
                                v-model="form.slug"
                                autocomplete="off"
                                spellcheck="false"
                                maxlength="63"
                                class="min-w-32 flex-1 font-mono"
                                data-test="status-page-slug"
                            />
                        </div>
                        <p
                            v-if="page?.published && form.slug !== page.slug"
                            class="text-xs text-muted-foreground"
                        >
                            The old address will stop working.
                        </p>
                        <InputError :message="form.errors.slug" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="status-homepage"
                            >Your website (optional)</Label
                        >
                        <Input
                            id="status-homepage"
                            v-model="form.homepage_url"
                            type="url"
                            autocomplete="off"
                            placeholder="https://acme.dev"
                        />
                        <InputError :message="form.errors.homepage_url" />
                    </div>
                    <label class="flex items-start gap-2 text-sm">
                        <Checkbox
                            class="mt-0.5"
                            :model-value="form.show_response_times"
                            @update:model-value="
                                form.show_response_times = $event === true
                            "
                        />
                        <span
                            >Show the response chart
                            <span class="block text-xs text-muted-foreground"
                                >Visitors see when things got slower, without
                                the actual times.</span
                            ></span
                        >
                    </label>
                    <label class="flex items-start gap-2 text-sm">
                        <Checkbox
                            class="mt-0.5"
                            :model-value="form.published"
                            data-test="status-page-published"
                            @update:model-value="
                                form.published = $event === true
                            "
                        />
                        <span
                            >Published
                            <span class="block text-xs text-muted-foreground"
                                >Anyone with the address can see the page, and
                                search engines may list it.</span
                            ></span
                        >
                    </label>
                </div>
            </PageSection>
        </form>

        <PageSection
            v-if="page && domain"
            title="Your own domain"
            description="Serve this page from a subdomain you own. The Bilis address keeps working."
        >
            <div class="mt-4 max-w-3xl">
                <StatusPageDomainCard
                    :domain="domain"
                    :processing="domainPending"
                    :error="domainError"
                    @save="saveDomain"
                    @check="checkDomain"
                    @remove="removingDomain = true"
                />
            </div>
        </PageSection>

        <PageSection v-if="page" title="Delete">
            <div class="mt-4">
                <Button
                    type="button"
                    variant="outline"
                    data-test="status-page-delete"
                    @click="deletingPage = true"
                    >Delete status page</Button
                >
            </div>
        </PageSection>

        <ConfirmDeleteDialog
            :open="deletingPage"
            title="Delete this status page?"
            :processing="deletePending"
            @update:open="deletingPage = $event"
            @confirm="deletePage"
        >
            Its address stops working and its updates are deleted. The uptime
            checks stay.
        </ConfirmDeleteDialog>
        <ConfirmDeleteDialog
            :open="removingDomain"
            title="Remove this domain?"
            :processing="domainPending"
            @update:open="removingDomain = $event"
            @confirm="removeDomain"
        >
            It stops showing your status page within seconds. The page stays at
            its Bilis address.
        </ConfirmDeleteDialog>
        <ConfirmDeleteDialog
            :open="deletingUpdate !== null"
            title="Delete this update?"
            :processing="deletePending"
            @update:open="deletingUpdate = $event ? deletingUpdate : null"
            @confirm="deleteUpdate"
        >
            It disappears from the public page.
        </ConfirmDeleteDialog>
    </div>
</template>
