<script setup lang="ts">
import { computed, toRef } from 'vue';
import FormDialog from '@/components/app/FormDialog.vue';
import FormField from '@/components/app/FormField.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useI18n } from '@/composables/useI18n';
import { useResourceForm } from '@/composables/useResourceForm';
import { destroy, store, update } from '@/routes/health/habits';
import type { HabitSummary } from '@/types';

const props = defineProps<{
    habit?: (HabitSummary & { active?: boolean }) | null;
}>();

const open = defineModel<boolean>('open', { default: false });

const { t } = useI18n();

const { form, submitTo } = useResourceForm(toRef(open), () => ({
    name: props.habit?.name ?? '',
    description: props.habit?.description ?? null,
    frequency: props.habit?.frequency ?? 'daily',
    target_per_week: props.habit?.target_per_week ?? 3,
    active: props.habit?.active ?? true,
}));

const frequencyOptions = computed(() => [
    { value: 'daily', label: t('Every day') },
    { value: 'weekly', label: t('Some days a week') },
]);

const targetOptions = computed(() =>
    Array.from({ length: 7 }, (_, index) => ({
        value: index + 1,
        label: t(':count× per week', { count: index + 1 }),
    })),
);

function submit() {
    submitTo(props.habit ? update(props.habit.id) : store(), (data) => ({
        ...data,
        target_per_week:
            data.frequency === 'weekly' ? data.target_per_week : null,
    }));
}
</script>

<template>
    <FormDialog
        v-model:open="open"
        :title="habit ? t('Edit habit') : t('New habit')"
        :processing="form.processing"
        :delete-url="habit ? destroy.url(habit.id) : null"
        :delete-title="t('Delete this habit?')"
        :delete-description="t('Its history will be deleted too.')"
        @submit="submit"
    >
        <FormField
            :label="t('Name')"
            for="habit-name"
            :error="form.errors.name"
        >
            <Input
                id="habit-name"
                v-model="form.name"
                required
                maxlength="100"
                :placeholder="t('e.g. Drink water')"
            />
        </FormField>

        <div class="grid grid-cols-2 gap-3">
            <FormField
                :label="t('How often')"
                for="habit-frequency"
                :error="form.errors.frequency"
            >
                <NativeSelect
                    id="habit-frequency"
                    v-model="form.frequency"
                    :options="frequencyOptions"
                />
            </FormField>
            <FormField
                v-if="form.frequency === 'weekly'"
                :label="t('Weekly target')"
                for="habit-target"
                :error="form.errors.target_per_week"
            >
                <NativeSelect
                    id="habit-target"
                    v-model="form.target_per_week"
                    :options="targetOptions"
                />
            </FormField>
        </div>

        <FormField
            :label="t('Description')"
            for="habit-description"
            :error="form.errors.description"
            optional
        >
            <Input
                id="habit-description"
                v-model="form.description"
                maxlength="255"
            />
        </FormField>

        <Label v-if="habit" for="habit-active" class="font-normal">
            <Checkbox id="habit-active" v-model="form.active" />
            {{ t('Active (show in my week)') }}
        </Label>
    </FormDialog>
</template>
