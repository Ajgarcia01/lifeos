<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Label } from '@/components/ui/label';
import { useI18n } from '@/composables/useI18n';

defineProps<{
    label: string;
    for?: string;
    error?: string;
    hint?: string;
    optional?: boolean;
}>();

const { t } = useI18n();
</script>

<template>
    <div class="grid min-w-0 grid-cols-[minmax(0,1fr)] gap-2">
        <Label :for="$props.for" class="justify-between">
            <span>{{ label }}</span>
            <span
                v-if="optional"
                class="text-xs font-normal text-muted-foreground"
            >
                {{ t('Optional') }}
            </span>
        </Label>
        <slot />
        <p v-if="hint && !error" class="text-xs text-muted-foreground">
            {{ hint }}
        </p>
        <InputError :message="error" />
    </div>
</template>
