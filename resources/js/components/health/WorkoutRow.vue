<script setup lang="ts">
import { computed } from 'vue';
import { useFormat } from '@/composables/useFormat';
import { useI18n } from '@/composables/useI18n';
import { workoutTypes } from '@/lib/health';
import type { Workout } from '@/types';

const props = defineProps<{
    workout: Workout;
    today: string;
}>();

const emit = defineEmits<{ edit: [workout: Workout] }>();

const { t } = useI18n();
const { relativeDay, distance, duration } = useFormat();

const meta = computed(() =>
    [
        props.workout.distance_km !== null
            ? distance(props.workout.distance_km)
            : null,
        duration(props.workout.duration_seconds) || null,
        props.workout.rpe
            ? t('Effort :rpe/10', { rpe: props.workout.rpe })
            : null,
    ].filter(Boolean),
);
</script>

<template>
    <button
        type="button"
        class="flex w-full items-center gap-3 rounded-xl px-2 py-2.5 text-left transition-colors hover:bg-muted/60 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        @click="emit('edit', workout)"
    >
        <span
            class="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary"
        >
            <component
                :is="workoutTypes[workout.type]?.icon"
                class="size-4"
                aria-hidden="true"
            />
        </span>
        <span class="min-w-0 flex-1">
            <span class="block truncate text-sm font-medium">
                {{ workout.title }}
            </span>
            <span class="block text-xs text-muted-foreground">
                {{ relativeDay(workout.workout_date, today) }}
                <template v-for="item in meta" :key="item">
                    · {{ item }}</template
                >
            </span>
        </span>
    </button>
</template>
