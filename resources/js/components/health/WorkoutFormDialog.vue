<script setup lang="ts">
import { computed, toRef } from 'vue';
import FormDialog from '@/components/app/FormDialog.vue';
import FormField from '@/components/app/FormField.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { useFormat } from '@/composables/useFormat';
import { useI18n } from '@/composables/useI18n';
import { useResourceForm } from '@/composables/useResourceForm';
import { KM_PER_MILE, workoutTypes } from '@/lib/health';
import { destroy, store, update } from '@/routes/health/workouts';
import type { HealthOptions, Workout } from '@/types';

const props = defineProps<{
    workout?: Workout | null;
    options: HealthOptions;
    defaultDate: string;
}>();

const open = defineModel<boolean>('open', { default: false });

const { t } = useI18n();
const { preferences, distanceUnit } = useFormat();

function toUserDistance(km: number | null): number | null {
    if (km === null) {
        return null;
    }

    return preferences.value.units === 'imperial'
        ? Math.round((km / KM_PER_MILE) * 100) / 100
        : km;
}

const { form, submitTo } = useResourceForm(toRef(open), () => ({
    workout_date: props.workout?.workout_date ?? props.defaultDate,
    type: props.workout?.type ?? 'running',
    title: props.workout?.title ?? '',
    distance: toUserDistance(props.workout?.distance_km ?? null),
    duration_minutes: props.workout?.duration_seconds
        ? Math.round(props.workout.duration_seconds / 6) / 10
        : null,
    calories: props.workout?.calories ?? null,
    rpe: props.workout?.rpe ?? null,
    notes: props.workout?.notes ?? null,
}));

const typeOptions = computed(() =>
    props.options.workoutTypes.map((value) => ({
        value,
        label: t(workoutTypes[value]?.label ?? value),
    })),
);

const rpeOptions = computed(() =>
    Array.from({ length: 10 }, (_, index) => ({
        value: index + 1,
        label: String(index + 1),
    })),
);

const showsDistance = computed(() =>
    props.options.distanceTypes.includes(form.type),
);

function submit() {
    submitTo(props.workout ? update(props.workout.id) : store(), (data) => ({
        ...data,
        title:
            data.title.trim() || t(workoutTypes[data.type]?.label ?? 'Workout'),
        distance: showsDistance.value ? data.distance : null,
    }));
}
</script>

<template>
    <FormDialog
        v-model:open="open"
        :title="workout ? t('Edit workout') : t('Log a workout')"
        :submit-label="workout ? t('Save') : t('Save workout')"
        :processing="form.processing"
        :delete-url="workout ? destroy.url(workout.id) : null"
        :delete-title="t('Delete this workout?')"
        @submit="submit"
    >
        <div class="grid grid-cols-2 gap-3">
            <FormField
                :label="t('Date')"
                for="workout-date"
                :error="form.errors.workout_date"
            >
                <Input
                    id="workout-date"
                    v-model="form.workout_date"
                    type="date"
                    :max="defaultDate"
                    required
                />
            </FormField>
            <FormField
                :label="t('Type')"
                for="workout-type"
                :error="form.errors.type"
            >
                <NativeSelect
                    id="workout-type"
                    v-model="form.type"
                    :options="typeOptions"
                />
            </FormField>
        </div>

        <FormField
            :label="t('Title')"
            for="workout-title"
            :error="form.errors.title"
            :hint="t('Leave empty to use the type as title')"
        >
            <Input
                id="workout-title"
                v-model="form.title"
                maxlength="255"
                :placeholder="t(workoutTypes[form.type]?.label ?? 'Workout')"
            />
        </FormField>

        <div class="grid grid-cols-2 gap-3">
            <FormField
                v-if="showsDistance"
                :label="`${t('Distance')} (${distanceUnit})`"
                for="workout-distance"
                :error="form.errors.distance"
                optional
            >
                <Input
                    id="workout-distance"
                    v-model="form.distance"
                    type="number"
                    inputmode="decimal"
                    step="0.01"
                    min="0"
                />
            </FormField>
            <FormField
                :label="t('Duration (min)')"
                for="workout-duration"
                :error="form.errors.duration_minutes"
                optional
            >
                <Input
                    id="workout-duration"
                    v-model="form.duration_minutes"
                    type="number"
                    inputmode="decimal"
                    step="0.1"
                    min="0"
                />
            </FormField>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <FormField
                :label="t('Effort (1–10)')"
                for="workout-rpe"
                :error="form.errors.rpe"
                optional
            >
                <NativeSelect
                    id="workout-rpe"
                    v-model="form.rpe"
                    :options="rpeOptions"
                    placeholder="—"
                />
            </FormField>
            <FormField
                :label="t('Calories')"
                for="workout-calories"
                :error="form.errors.calories"
                optional
            >
                <Input
                    id="workout-calories"
                    v-model="form.calories"
                    type="number"
                    inputmode="numeric"
                    min="0"
                />
            </FormField>
        </div>

        <FormField
            :label="t('Notes')"
            for="workout-notes"
            :error="form.errors.notes"
            optional
        >
            <Textarea id="workout-notes" v-model="form.notes" rows="2" />
        </FormField>
    </FormDialog>
</template>
