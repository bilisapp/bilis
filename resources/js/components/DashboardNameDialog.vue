<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { store, update } from '@/routes/metrics/dashboards';

/** Name a new dashboard, or rename the one passed in. */
const props = defineProps<{
    open: boolean;
    teamSlug: string;
    dashboard?: { id: number; name: string } | null;
}>();

const emit = defineEmits<{
    (event: 'update:open', value: boolean): void;
}>();

const form = useForm({ name: '' });

watch(
    () => props.open,
    (open) => {
        if (open) {
            form.clearErrors();
            form.name = props.dashboard?.name ?? '';
        }
    },
    { immediate: true },
);

function submit() {
    const options = {
        preserveScroll: true,
        onSuccess: () => emit('update:open', false),
    };

    if (props.dashboard) {
        form.patch(update([props.teamSlug, props.dashboard.id]).url, {
            ...options,
            only: ['dashboard', 'dashboards'],
        });
    } else {
        form.post(store(props.teamSlug).url, options);
    }
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent>
            <form class="space-y-6" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>{{
                        dashboard ? 'Rename dashboard' : 'New dashboard'
                    }}</DialogTitle>
                    <DialogDescription>
                        Everyone on the team sees the same dashboards.
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label for="dashboard-name">Name</Label>
                    <Input
                        id="dashboard-name"
                        v-model="form.name"
                        data-test="dashboard-name"
                        placeholder="Checkout health"
                        maxlength="120"
                        required
                    />
                    <InputError :message="form.errors.name" />
                </div>

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button type="button" variant="outline">Cancel</Button>
                    </DialogClose>
                    <Button
                        type="submit"
                        data-test="dashboard-name-submit"
                        :disabled="form.processing"
                    >
                        {{ dashboard ? 'Rename' : 'Create dashboard' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
