<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { KeyRound, Plus } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import CreateProjectModal from '@/components/CreateProjectModal.vue';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { index as projectsIndex, show as projectShow } from '@/routes/projects';
import type { LogProject } from '@/types';

/**
 * What a section shows before it has ever held anything: never a bare "no
 * data", always the next step. A team without a project is sent to make one
 * (nothing can arrive without a key, and a key belongs to a project); a team
 * with projects gets the section's own setup in the default slot, a way to
 * the project's API keys, and the docs.
 *
 * It carries no border of its own: pass `class="border-t"` where it opens
 * a band, leave it off inside a list that already has a header rule.
 *
 * The slot receives the selected `project` so a snippet can name it. Only
 * pass `waiting` when the page really does refresh itself behind the panel.
 */
const props = withDefaults(
    defineProps<{
        /** e.g. "Send your first trace". */
        title: string;
        teamSlug: string;
        projects: LogProject[];
        /** What a project collects here, for the no-project step: "traces". */
        signal: string;
        docsHref?: string;
        docsLabel?: string;
        /** A live "waiting for the first one" line, for self-refreshing pages. */
        waiting?: string;
    }>(),
    { docsHref: undefined, docsLabel: 'Read the guide', waiting: undefined },
);

const selectedSlug = ref<string>(props.projects[0]?.slug ?? '');

watch(
    () => props.projects,
    (projects) => {
        if (!projects.some((project) => project.slug === selectedSlug.value)) {
            selectedSlug.value = projects[0]?.slug ?? '';
        }
    },
);

const selectedProject = computed<LogProject | null>(
    () =>
        props.projects.find((project) => project.slug === selectedSlug.value) ??
        null,
);
</script>

<template>
    <section
        class="flex flex-col px-4 py-8 md:px-10"
        data-test="setup-panel"
        :data-stage="projects.length === 0 ? 'no-projects' : 'setup'"
    >
        <div
            v-if="projects.length === 0"
            class="flex flex-col items-start gap-4"
            data-test="setup-panel-no-projects"
        >
            <div class="flex flex-col gap-1">
                <p class="text-base font-semibold tracking-tight">
                    Create a project first
                </p>
                <p class="max-w-prose text-sm text-muted-foreground">
                    A project is one application: it owns the API keys your
                    exporters authenticate with, and its {{ signal }} appear
                    here. Nothing can arrive until one exists.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <CreateProjectModal :team-slug="teamSlug">
                    <Button data-test="setup-panel-create-project">
                        <Plus /> Create your first project
                    </Button>
                </CreateProjectModal>

                <Button variant="ghost" class="text-muted-foreground" as-child>
                    <Link :href="projectsIndex(teamSlug)">All projects</Link>
                </Button>
            </div>
        </div>

        <div v-else class="flex max-w-3xl flex-col gap-4">
            <header class="flex flex-wrap items-end justify-between gap-4">
                <div class="flex flex-col gap-1">
                    <p class="text-base font-semibold tracking-tight">
                        {{ title }}
                    </p>
                    <p
                        v-if="$slots.description"
                        class="max-w-prose text-sm text-muted-foreground"
                    >
                        <slot name="description" />
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <Select v-if="projects.length > 1" v-model="selectedSlug">
                        <SelectTrigger
                            size="sm"
                            class="w-44"
                            data-test="setup-panel-project"
                        >
                            <SelectValue placeholder="Project" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="project in projects"
                                :key="project.slug"
                                :value="project.slug"
                            >
                                {{ project.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>

                    <Button
                        v-if="selectedProject"
                        variant="outline"
                        size="sm"
                        as-child
                        data-test="setup-panel-keys"
                    >
                        <Link
                            :href="
                                projectShow([teamSlug, selectedProject.slug])
                            "
                        >
                            <KeyRound /> API keys
                        </Link>
                    </Button>
                </div>
            </header>

            <slot :project="selectedProject" />

            <p class="text-sm text-muted-foreground">
                Use a key from
                <span class="font-medium text-foreground">{{
                    selectedProject?.name ?? 'your project'
                }}</span>
                — it is shown once, when you create it, and only its hash is
                stored.
                <template v-if="docsHref">
                    <a
                        :href="docsHref"
                        class="font-medium text-foreground underline underline-offset-4"
                        data-test="setup-panel-docs"
                        >{{ docsLabel }}</a
                    >.
                </template>
            </p>

            <p
                v-if="waiting"
                class="flex items-center gap-2 text-sm text-muted-foreground"
                data-test="setup-panel-waiting"
            >
                <span class="relative flex size-2">
                    <span
                        class="absolute inline-flex size-2 animate-ping rounded-full bg-severity-info opacity-60 motion-reduce:hidden"
                    />
                    <span
                        class="relative inline-flex size-2 rounded-full bg-severity-info"
                    />
                </span>
                {{ waiting }}
            </p>
        </div>
    </section>
</template>
