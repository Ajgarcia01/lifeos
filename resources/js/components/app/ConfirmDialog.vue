<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { useI18n } from '@/composables/useI18n';

withDefaults(
    defineProps<{
        title: string;
        description?: string;
        confirmLabel?: string;
        destructive?: boolean;
        processing?: boolean;
    }>(),
    {
        destructive: true,
        processing: false,
    },
);

const open = defineModel<boolean>('open', { default: false });
const emit = defineEmits<{ confirm: [] }>();

const { t } = useI18n();
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{ title }}</DialogTitle>
                <DialogDescription v-if="description">
                    {{ description }}
                </DialogDescription>
            </DialogHeader>
            <div class="grid grid-cols-2 gap-2">
                <!-- When confirming is the red action, Cancel stays neutral so the two never look alike. -->
                <Button
                    :variant="destructive ? 'outline' : 'destructive'"
                    class="w-full"
                    @click="open = false"
                >
                    {{ t('Cancel') }}
                </Button>
                <Button
                    class="w-full"
                    :variant="destructive ? 'destructive' : 'default'"
                    :disabled="processing"
                    data-test="confirm-button"
                    @click="emit('confirm')"
                >
                    <Spinner v-if="processing" />
                    {{ confirmLabel ?? t('Delete') }}
                </Button>
            </div>
        </DialogContent>
    </Dialog>
</template>
