<script setup lang="ts">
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

/**
 * "Delete this?" for things cheap to make again — a dashboard, a card. The
 * slot says what goes and what stays. Deleting data or access asks for the
 * name to be typed instead (`DeleteProjectModal`).
 */
const props = defineProps<{
    open: boolean;
    title: string;
    processing?: boolean;
}>();

const emit = defineEmits<{
    (event: 'update:open', value: boolean): void;
    (event: 'confirm'): void;
}>();

/**
 * Stays open while the delete is in flight, so a failure is still seen.
 */
function setOpen(value: boolean): void {
    if (!value && props.processing) {
        return;
    }

    emit('update:open', value);
}
</script>

<template>
    <Dialog :open="open" @update:open="setOpen">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>{{ title }}</DialogTitle>
                <DialogDescription><slot /></DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2">
                <DialogClose as-child>
                    <Button variant="outline" :disabled="processing">
                        Cancel
                    </Button>
                </DialogClose>
                <Button
                    variant="destructive"
                    data-test="confirm-delete"
                    :disabled="processing"
                    @click="emit('confirm')"
                >
                    Delete
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
