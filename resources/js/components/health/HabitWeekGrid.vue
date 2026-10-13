<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Check, Pencil } from '@lucide/vue';
import { reactive } from 'vue';
import { useFormat } from '@/composables/useFormat';
import { useI18n } from '@/composables/useI18n';
import { toggle } from '@/routes/health/habits';
import type { HabitWeek } from '@/types';

defineProps<{
    habits: HabitWeek[];
    today: string;
}>();

const emit = defineEmits<{ edit: [habit: HabitWeek] }>();

const { t } = useI18n();
const { friendlyDate } = useFormat();

// Optimistic overrides keyed by "habitId:date" while a toggle is in flight.
const pending = reactive<Record<string, boolean>>({});

function key(habitId: number, date: string) {
    return `${habitId}:${date}`;
}

function isDone(habit: HabitWeek, date: string, done: boolean): boolean {
    return pending[key(habit.id, date)] ?? done;
}

function toggleDay(habit: HabitWeek, date: string, done: boolean) {
    const id = key(habit.id, date);

    if (id in pending) {
        return;
    }

    pending[id] = !done;

    router.post(
        toggle.url(habit.id),
        { date },
        {
            preserveScroll: true,
            onFinish: () => delete pending[id],
        },
    );
}

function weekday(date: string) {
    return friendlyDate(date, { weekday: 'narrow' });
}
</script>

<template>
    <ul class="@container divide-y">
        <li
            v-for="habit in habits"
            :key="habit.id"
            class="flex flex-col gap-3 py-3 first:pt-0 last:pb-0 @md:flex-row @md:items-center"
        >
            <div class="flex min-w-0 flex-1 items-center gap-2">
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium">{{ habit.name }}</p>
                    <p class="text-xs text-muted-foreground">
                        {{
                            t(':done of :target this week', {
                                done: habit.completed_this_week,
                                target: habit.weekly_target,
                            })
                        }}
                    </p>
                </div>
                <button
                    type="button"
                    class="rounded-md p-1.5 text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    :aria-label="t('Edit :name', { name: habit.name })"
                    @click="emit('edit', habit)"
                >
                    <Pencil class="size-3.5" />
                </button>
            </div>

            <div class="flex justify-between gap-1 @md:justify-end">
                <button
                    v-for="day in habit.days"
                    :key="day.date"
                    type="button"
                    :disabled="day.future"
                    class="flex size-9 flex-col items-center justify-center rounded-full border text-[10px] font-medium uppercase transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-40"
                    :class="[
                        isDone(habit, day.date, day.done)
                            ? 'border-primary bg-primary text-primary-foreground'
                            : 'bg-card text-muted-foreground hover:border-primary/60',
                        day.date === today && !isDone(habit, day.date, day.done)
                            ? 'border-primary/70 text-foreground'
                            : '',
                    ]"
                    :aria-pressed="isDone(habit, day.date, day.done)"
                    :aria-label="
                        t(':habit on :date', {
                            habit: habit.name,
                            date: friendlyDate(day.date),
                        })
                    "
                    @click="
                        toggleDay(
                            habit,
                            day.date,
                            isDone(habit, day.date, day.done),
                        )
                    "
                >
                    <Check
                        v-if="isDone(habit, day.date, day.done)"
                        class="size-4"
                    />
                    <span v-else>{{ weekday(day.date) }}</span>
                </button>
            </div>
        </li>
    </ul>
</template>
