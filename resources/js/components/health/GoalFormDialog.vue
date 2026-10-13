<script setup lang="ts">
import { computed, toRef } from 'vue';
import FormDialog from '@/components/app/FormDialog.vue';
import FormField from '@/components/app/FormField.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { useI18n } from '@/composables/useI18n';
import { useResourceForm } from '@/composables/useResourceForm';
import { goalStatusLabels, goalTypeLabels } from '@/lib/health';
import { destroy, store, update } from '@/routes/health/goals';
import type { HealthGoal, HealthOptions } from '@/types';

const props = defineProps<{
    goal?: HealthGoal | null;
    options: HealthOptions;
}>();

const open = defineModel<boolean>('open', { default: false });

const { t } = useI18n();

const { form, submitTo } = useResourceForm(toRef(open), () => ({
    title: props.goal?.title ?? '',
    description: props.goal?.description ?? null,
    type: props.goal?.type ?? 'running',
    status: props.goal?.status ?? 'active',
    target_value: props.goal?.target_value ?? null,
    current_value: props.goal?.current_value ?? null,
    unit: props.goal?.unit ?? null,
    target_date: props.goal?.target_date ?? null,
}));

const typeOptions = computed(() =>
    props.options.goalTypes.map((value) => ({
        value,
        label: t(goalTypeLabels[value] ?? value),
    })),
);

const statusOptions = computed(() =>
    props.options.goalStatuses.map((value) => ({
        value,
        label: t(goalStatusLabels[value] ?? value),
    })),
);

function submit() {
    submitTo(props.goal ? update(props.goal.id) : store());
}
</script>

<template>
    <FormDialog
        v-model:open="open"
        :title="goal ? t('Edit goal') : t('New goal')"
        :processing="form.processing"
        :delete-url="goal ? destroy.url(goal.id) : null"
        :delete-title="t('Delete this goal?')"
        :delete-description="t('Linked tasks are kept. This cannot be undone.')"
        @submit="submit"
    >
        <FormField
            :label="t('Title')"
            for="goal-title"
            :error="form.errors.title"
        >
            <Input
                id="goal-title"
                v-model="form.title"
                required
                maxlength="255"
                :placeholder="t('e.g. Run the Valencia half marathon')"
            />
        </FormField>

        <div class="grid grid-cols-2 gap-3">
            <FormField
                :label="t('Type')"
                for="goal-type"
                :error="form.errors.type"
            >
                <NativeSelect
                    id="goal-type"
                    v-model="form.type"
                    :options="typeOptions"
                />
            </FormField>
            <FormField
                :label="t('Target date')"
                for="goal-date"
                :error="form.errors.target_date"
                optional
            >
                <Input id="goal-date" v-model="form.target_date" type="date" />
            </FormField>
        </div>

        <div class="grid grid-cols-3 gap-3">
            <FormField
                :label="t('Current')"
                for="goal-current"
                :error="form.errors.current_value"
                optional
            >
                <Input
                    id="goal-current"
                    v-model="form.current_value"
                    type="number"
                    step="0.01"
                    min="0"
                    inputmode="decimal"
                />
            </FormField>
            <FormField
                :label="t('Target')"
                for="goal-target"
                :error="form.errors.target_value"
                optional
            >
                <Input
                    id="goal-target"
                    v-model="form.target_value"
                    type="number"
                    step="0.01"
                    min="0"
                    inputmode="decimal"
                />
            </FormField>
            <FormField
                :label="t('Unit')"
                for="goal-unit"
                :error="form.errors.unit"
                optional
            >
                <Input
                    id="goal-unit"
                    v-model="form.unit"
                    maxlength="20"
                    placeholder="km"
                />
            </FormField>
        </div>

        <FormField
            v-if="goal"
            :label="t('Status')"
            for="goal-status"
            :error="form.errors.status"
        >
            <NativeSelect
                id="goal-status"
                v-model="form.status"
                :options="statusOptions"
            />
        </FormField>

        <FormField
            :label="t('Notes')"
            for="goal-description"
            :error="form.errors.description"
            optional
        >
            <Textarea
                id="goal-description"
                v-model="form.description"
                rows="2"
            />
        </FormField>
    </FormDialog>
</template>
