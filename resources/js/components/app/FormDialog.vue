<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import FormDialogActions from '@/components/app/FormDialogActions.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useI18n } from '@/composables/useI18n';

/**
 * Shared create/edit dialog: fields go in the default slot, the parent
 * handles `submit`. When `deleteUrl` is set a confirmed delete is offered.
 */
const props = defineProps<{
    title: string;
    description?: string;
    submitLabel?: string;
    processing?: boolean;
    deleteUrl?: string | null;
    deleteTitle?: string;
    deleteDescription?: string;
}>();

const open = defineModel<boolean>('open', { default: false });
const emit = defineEmits<{ submit: []; deleted: [] }>();

const { t } = useI18n();

const confirmingDelete = ref(false);
const deleting = ref(false);

function confirmDelete() {
    if (!props.deleteUrl) {
        return;
    }

    deleting.value = true;
    router.delete(props.deleteUrl, {
        preserveScroll: true,
        onSuccess: () => {
            confirmingDelete.value = false;
            open.value = false;
            emit('deleted');
        },
        onFinish: () => (deleting.value = false),
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ title }}</DialogTitle>
                <DialogDescription v-if="description">
                    {{ description }}
                </DialogDescription>
            </DialogHeader>

            <form
                class="grid min-w-0 grid-cols-[minmax(0,1fr)] gap-4"
                @submit.prevent="emit('submit')"
            >
                <slot />

                <FormDialogActions
                    :submit-label="submitLabel ?? t('Save')"
                    :processing="processing"
                    :can-delete="!!deleteUrl"
                    @cancel="open = false"
                    @delete="confirmingDelete = true"
                />
            </form>
        </DialogContent>
    </Dialog>

    <ConfirmDialog
        v-model:open="confirmingDelete"
        :title="deleteTitle ?? t('Delete this item?')"
        :description="deleteDescription ?? t('This cannot be undone.')"
        :processing="deleting"
        @confirm="confirmDelete"
    />
</template>
