<script setup lang="ts">
import { Trash2 } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useI18n } from '@/composables/useI18n';

/**
 * Footer for form dialogs: full-width Cancel / submit pair, plus an
 * optional delete action underneath when editing.
 */
defineProps<{
    submitLabel: string;
    processing?: boolean;
    canDelete?: boolean;
}>();

const emit = defineEmits<{ cancel: []; delete: [] }>();

const { t } = useI18n();
</script>

<template>
    <div class="mt-2 grid gap-2">
        <div class="grid grid-cols-2 gap-2">
            <Button
                type="button"
                variant="destructive"
                class="w-full"
                @click="emit('cancel')"
            >
                {{ t('Cancel') }}
            </Button>
            <Button type="submit" class="w-full" :disabled="processing">
                <Spinner v-if="processing" />
                {{ submitLabel }}
            </Button>
        </div>
        <Button
            v-if="canDelete"
            type="button"
            variant="ghost"
            class="w-full text-destructive hover:text-destructive"
            @click="emit('delete')"
        >
            <Trash2 />
            {{ t('Delete') }}
        </Button>
    </div>
</template>
