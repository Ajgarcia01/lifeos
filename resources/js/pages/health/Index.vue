<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Activity, Flag, Plus, Repeat } from '@lucide/vue';
import { ref } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageShell from '@/components/app/PageShell.vue';
import SectionCard from '@/components/app/SectionCard.vue';
import GoalCard from '@/components/health/GoalCard.vue';
import GoalFormDialog from '@/components/health/GoalFormDialog.vue';
import HabitFormDialog from '@/components/health/HabitFormDialog.vue';
import HabitWeekGrid from '@/components/health/HabitWeekGrid.vue';
import WeekSummaryCard from '@/components/health/WeekSummaryCard.vue';
import WorkoutFormDialog from '@/components/health/WorkoutFormDialog.vue';
import WorkoutRow from '@/components/health/WorkoutRow.vue';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';
import { index as healthIndex } from '@/routes/health';
import { index as workoutsIndex } from '@/routes/health/workouts';
import type {
    HabitSummary,
    HabitWeek,
    HealthGoal,
    HealthOptions,
    WeekSummary,
    Workout,
} from '@/types';

defineProps<{
    today: string;
    week: WeekSummary;
    habits: HabitWeek[];
    inactiveHabits: HabitSummary[];
    goals: HealthGoal[];
    workouts: Workout[];
    options: HealthOptions;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Health', href: healthIndex() }] },
});

const { t } = useI18n();

const workoutOpen = ref(false);
const activeWorkout = ref<Workout | null>(null);
const goalOpen = ref(false);
const activeGoal = ref<HealthGoal | null>(null);
const habitOpen = ref(false);
const activeHabit = ref<(HabitSummary & { active?: boolean }) | null>(null);

function openWorkout(workout: Workout | null = null) {
    activeWorkout.value = workout;
    workoutOpen.value = true;
}

function openGoal(goal: HealthGoal | null = null) {
    activeGoal.value = goal;
    goalOpen.value = true;
}

function openHabit(habit: HabitSummary | HabitWeek | null, active = true) {
    activeHabit.value = habit ? { ...habit, active } : null;
    habitOpen.value = true;
}
</script>

<template>
    <PageShell
        :title="t('Health')"
        :description="t('Training, goals and small daily habits.')"
        width="wide"
    >
        <template #actions>
            <Button @click="openWorkout()">
                <Plus />
                {{ t('Log a workout') }}
            </Button>
        </template>

        <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_22rem]">
            <div class="space-y-5">
                <WeekSummaryCard :week="week" />

                <SectionCard :title="t('Habits')" :icon="Repeat">
                    <template #action>
                        <Button
                            variant="ghost"
                            size="sm"
                            @click="openHabit(null)"
                        >
                            <Plus />
                            {{ t('Habit') }}
                        </Button>
                    </template>

                    <HabitWeekGrid
                        v-if="habits.length"
                        :habits="habits"
                        :today="today"
                        @edit="(habit) => openHabit(habit)"
                    />
                    <EmptyState
                        v-else
                        compact
                        :icon="Repeat"
                        :title="t('No habits yet')"
                        :description="
                            t(
                                'Drink water, read, stretch… pick one small thing.',
                            )
                        "
                    />

                    <details
                        v-if="inactiveHabits.length"
                        class="mt-4 text-sm text-muted-foreground"
                    >
                        <summary class="cursor-pointer select-none">
                            {{
                                t(':count paused habits', {
                                    count: inactiveHabits.length,
                                })
                            }}
                        </summary>
                        <ul class="mt-2 space-y-1">
                            <li v-for="habit in inactiveHabits" :key="habit.id">
                                <button
                                    type="button"
                                    class="hover:text-foreground"
                                    @click="openHabit(habit, false)"
                                >
                                    {{ habit.name }}
                                </button>
                            </li>
                        </ul>
                    </details>
                </SectionCard>

                <SectionCard :title="t('Recent workouts')" :icon="Activity">
                    <template #action>
                        <Link
                            :href="workoutsIndex()"
                            class="text-xs font-medium text-muted-foreground hover:text-foreground"
                        >
                            {{ t('See all') }}
                        </Link>
                    </template>
                    <div v-if="workouts.length" class="-mx-2">
                        <WorkoutRow
                            v-for="workout in workouts"
                            :key="workout.id"
                            :workout="workout"
                            :today="today"
                            @edit="openWorkout"
                        />
                    </div>
                    <EmptyState
                        v-else
                        compact
                        :icon="Activity"
                        :title="t('No workouts yet')"
                        :description="
                            t(
                                'Log a run, a gym session or a walk to see your week.',
                            )
                        "
                    />
                </SectionCard>
            </div>

            <SectionCard :title="t('Goals')" :icon="Flag" class="self-start">
                <template #action>
                    <Button variant="ghost" size="sm" @click="openGoal()">
                        <Plus />
                        {{ t('Goal') }}
                    </Button>
                </template>
                <div v-if="goals.length" class="space-y-2">
                    <GoalCard
                        v-for="goal in goals"
                        :key="goal.id"
                        :goal="goal"
                        :today="today"
                        @edit="openGoal"
                    />
                </div>
                <EmptyState
                    v-else
                    compact
                    :icon="Flag"
                    :title="t('No goals yet')"
                    :description="t('A race, a distance or a habit to build.')"
                />
            </SectionCard>
        </div>

        <WorkoutFormDialog
            v-model:open="workoutOpen"
            :workout="activeWorkout"
            :options="options"
            :default-date="today"
        />
        <GoalFormDialog
            v-model:open="goalOpen"
            :goal="activeGoal"
            :options="options"
        />
        <HabitFormDialog v-model:open="habitOpen" :habit="activeHabit" />
    </PageShell>
</template>
