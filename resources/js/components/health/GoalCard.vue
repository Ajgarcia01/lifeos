<script setup lang="ts">
import { Flag } from '@lucide/vue';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { useFormat } from '@/composables/useFormat';
import { useI18n } from '@/composables/useI18n';
import { goalStatusLabels, goalTypeLabels } from '@/lib/health';
import type { HealthGoal } from '@/types';

const props = defineProps<{
    goal: HealthGoal;
    today: string;
}>();

const emit = defineEmits<{ edit: [goal: HealthGoal] }>();

const { t } = useI18n();
const { relativeDay } = useFormat();

const valueLabel = computed(() => {
    const { current_value, target_value, unit } = props.goal;

    if (target_value === null) {
        return null;
    }

    const suffix = unit ? ` ${unit}` : '';

    return `${current_value ?? 0} / ${target_value}${suffix}`;
});
</script>

<template>
    <button
        type="button"
        class="flex w-full flex-col gap-2 rounded-xl border bg-card p-3 text-left transition-colors hover:border-primary/40 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        :class="{ 'opacity-70': goal.status !== 'active' }"
        @click="emit('edit', goal)"
    >
        <div class="flex items-start justify-between gap-2">
            <div class="flex min-w-0 items-center gap-2">
                <Flag
                    v-if="goal.type === 'race'"
                    class="size-4 shrink-0 text-primary"
                />
                <span class="truncate text-sm font-medium">
                    {{ goal.title }}
                </span>
            </div>
            <Badge
                v-if="goal.status !== 'active'"
                variant="secondary"
                class="shrink-0"
            >
                {{ t(goalStatusLabels[goal.status] ?? goal.status) }}
            </Badge>
        </div>

        <div
            v-if="goal.progress !== null"
            class="h-1.5 overflow-hidden rounded-full bg-muted"
            role="progressbar"
            :aria-valuenow="goal.progress"
            aria-valuemin="0"
            aria-valuemax="100"
            :aria-label="goal.title"
        >
            <div
                class="h-full rounded-full bg-primary"
                :style="{ width: `${goal.progress}%` }"
            />
        </div>

        <p class="text-xs text-muted-foreground">
            {{ t(goalTypeLabels[goal.type] ?? goal.type) }}
            <template v-if="valueLabel"> · {{ valueLabel }}</template>
            <template v-if="goal.target_date">
                · {{ relativeDay(goal.target_date, today) }}
            </template>
        </p>
    </button>
</template>
