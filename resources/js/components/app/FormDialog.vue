<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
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

            <form class="grid gap-4" @submit.prevent="emit('submit')">
                <slot />

                <DialogFooter class="mt-2 gap-2 sm:justify-between">
                    <Button
                        v-if="deleteUrl"
                        type="button"
                        variant="ghost"
                        class="text-destructive hover:text-destructive"
                        @click="confirmingDelete = true"
                    >
                        <Trash2 />
                        {{ t('Delete') }}
                    </Button>
                    <span v-else />
                    <div class="flex gap-2">
                        <Button
                            type="button"
                            variant="secondary"
                            @click="open = false"
                        >
                            {{ t('Cancel') }}
                        </Button>
                        <Button type="submit" :disabled="processing">
                            <Spinner v-if="processing" />
                            {{ submitLabel ?? t('Save') }}
                        </Button>
                    </div>
                </DialogFooter>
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
