<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Activity, Plus } from '@lucide/vue';
import { ref } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageShell from '@/components/app/PageShell.vue';
import WorkoutFormDialog from '@/components/health/WorkoutFormDialog.vue';
import WorkoutRow from '@/components/health/WorkoutRow.vue';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';
import { index as healthIndex } from '@/routes/health';
import { index } from '@/routes/health/workouts';
import type { HealthOptions, Workout } from '@/types';

defineProps<{
    today: string;
    workouts: Workout[];
    pagination: { current_page: number; last_page: number; total: number };
    options: HealthOptions;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Health', href: healthIndex() },
            { title: 'Workouts', href: index() },
        ],
    },
});

const { t } = useI18n();

const open = ref(false);
const active = ref<Workout | null>(null);

function openWorkout(workout: Workout | null = null) {
    active.value = workout;
    open.value = true;
}
</script>

<template>
    <PageShell
        :title="t('Workouts')"
        :description="t(':count logged in total', { count: pagination.total })"
    >
        <template #actions>
            <Button @click="openWorkout()">
                <Plus />
                {{ t('Log a workout') }}
            </Button>
        </template>

        <div
            v-if="workouts.length"
            class="rounded-2xl border bg-card p-1.5 shadow-xs"
        >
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
            :icon="Activity"
            :title="t('No workouts yet')"
            :description="
                t('Log a run, a gym session or a walk to see your week.')
            "
        />

        <nav
            v-if="pagination.last_page > 1"
            class="mt-6 flex items-center justify-between"
            :aria-label="t('Pagination')"
        >
            <Button
                variant="outline"
                :disabled="pagination.current_page <= 1"
                as-child
            >
                <Link
                    :href="
                        index({ query: { page: pagination.current_page - 1 } })
                    "
                    :class="{
                        'pointer-events-none opacity-50':
                            pagination.current_page <= 1,
                    }"
                >
                    {{ t('Newer') }}
                </Link>
            </Button>
            <span class="text-sm text-muted-foreground">
                {{ pagination.current_page }} / {{ pagination.last_page }}
            </span>
            <Button variant="outline" as-child>
                <Link
                    :href="
                        index({ query: { page: pagination.current_page + 1 } })
                    "
                    :class="{
                        'pointer-events-none opacity-50':
                            pagination.current_page >= pagination.last_page,
                    }"
                >
                    {{ t('Older') }}
                </Link>
            </Button>
        </nav>

        <WorkoutFormDialog
            v-model:open="open"
            :workout="active"
            :options="options"
            :default-date="today"
        />
    </PageShell>
</template>
