<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Check, Flag } from '@lucide/vue';
import { reactive } from 'vue';
import { useFormat } from '@/composables/useFormat';
import { useI18n } from '@/composables/useI18n';
import { index as healthIndex } from '@/routes/health';
import { toggle } from '@/routes/health/habits';
import type { TodayHealth } from '@/types';

const props = defineProps<{
    health: TodayHealth;
    today: string;
}>();

const { t } = useI18n();
const { distance, relativeDay } = useFormat();

const pending = reactive<Record<number, boolean>>({});

function done(habit: TodayHealth['habits'][number]) {
    return pending[habit.id] ?? habit.done_today;
}

function toggleHabit(habit: TodayHealth['habits'][number]) {
    if (habit.id in pending) {
        return;
    }

    pending[habit.id] = !habit.done_today;
    router.post(
        toggle.url(habit.id),
        { date: props.today },
        {
            preserveScroll: true,
            onFinish: () => delete pending[habit.id],
        },
    );
}
</script>

<template>
    <div class="space-y-4">
        <Link
            :href="healthIndex()"
            class="grid grid-cols-2 gap-3 rounded-xl text-center"
        >
            <div class="rounded-xl bg-muted/50 p-3">
                <p class="text-xl font-semibold tabular-nums">
                    {{ health.sessions
                    }}<span
                        v-if="health.target"
                        class="text-sm font-normal text-muted-foreground"
                        >/{{ health.target }}</span
                    >
                </p>
                <p class="text-xs text-muted-foreground">
                    {{ t('Sessions this week') }}
                </p>
            </div>
            <div class="rounded-xl bg-muted/50 p-3">
                <p class="text-xl font-semibold tabular-nums">
                    {{ distance(health.distance_km) }}
                </p>
                <p class="text-xs text-muted-foreground">
                    {{ t('This week') }}
                </p>
            </div>
        </Link>

        <div v-if="health.habits.length" class="flex flex-wrap gap-2">
            <button
                v-for="habit in health.habits"
                :key="habit.id"
                type="button"
                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-sm transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                :class="
                    done(habit)
                        ? 'border-primary bg-primary text-primary-foreground'
                        : 'bg-card hover:border-primary/60'
                "
                :aria-pressed="done(habit)"
                @click="toggleHabit(habit)"
            >
                <Check v-if="done(habit)" class="size-3.5" />
                {{ habit.name }}
            </button>
        </div>

        <p
            v-if="health.next_goal"
            class="flex items-center gap-2 text-sm text-muted-foreground"
        >
            <Flag class="size-4 text-primary" />
            <span>
                <span class="font-medium text-foreground">{{
                    health.next_goal.title
                }}</span>
                <template v-if="health.next_goal.target_date">
                    · {{ relativeDay(health.next_goal.target_date, today) }}
                </template>
            </span>
        </p>
    </div>
</template>
