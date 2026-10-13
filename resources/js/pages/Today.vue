<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    CalendarDays,
    CalendarPlus,
    CheckSquare,
    Compass,
    HeartPulse,
    Sparkles,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageShell from '@/components/app/PageShell.vue';
import SectionCard from '@/components/app/SectionCard.vue';
import EventFormDialog from '@/components/calendar/EventFormDialog.vue';
import EventListItem from '@/components/calendar/EventListItem.vue';
import QuickAddTask from '@/components/tasks/QuickAddTask.vue';
import TaskFormDialog from '@/components/tasks/TaskFormDialog.vue';
import TaskRow from '@/components/tasks/TaskRow.vue';
import AlertList from '@/components/today/AlertList.vue';
import HealthSnapshot from '@/components/today/HealthSnapshot.vue';
import UpcomingList from '@/components/today/UpcomingList.vue';
import { Button } from '@/components/ui/button';
import { useFormat } from '@/composables/useFormat';
import { useI18n } from '@/composables/useI18n';
import { index as tasksIndex } from '@/routes/tasks';
import type {
    EventItem,
    TaskItem,
    TaskOptions,
    TodayAlert,
    TodayHealth,
    UpcomingItem,
} from '@/types';

type TodayData = {
    date: string;
    greeting: string;
    events: EventItem[];
    tasks: TaskItem[];
    alerts: TodayAlert[];
    upcoming: UpcomingItem[];
    health: TodayHealth | null;
};

const props = defineProps<{
    today: TodayData;
    taskOptions: TaskOptions;
    eventCategories: string[];
}>();

const { t } = useI18n();
const { longDate } = useFormat();
const page = usePage();

const firstName = computed(() => page.props.auth.user.name.split(' ')[0]);

const eventDialogOpen = ref(false);
const activeEvent = ref<EventItem | null>(null);
const taskDialogOpen = ref(false);
const activeTask = ref<TaskItem | null>(null);

function openEvent(event: EventItem | null) {
    activeEvent.value = event;
    eventDialogOpen.value = true;
}

function openTask(task: TaskItem) {
    activeTask.value = task;
    taskDialogOpen.value = true;
}

const isQuietDay = computed(
    () =>
        !props.today.events.length &&
        !props.today.tasks.length &&
        !props.today.alerts.length,
);
</script>

<template>
    <PageShell
        :title="`${today.greeting}, ${firstName}`"
        :head-title="t('Today')"
        width="wide"
    >
        <template #eyebrow>
            <p class="text-sm text-muted-foreground first-letter:uppercase">
                {{ longDate(today.date) }}
            </p>
        </template>

        <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_22rem]">
            <div class="space-y-5">
                <EmptyState
                    v-if="isQuietDay"
                    :icon="Sparkles"
                    :title="t('A quiet day')"
                    :description="
                        t(
                            'Nothing scheduled and nothing pending. Add something or simply enjoy it.',
                        )
                    "
                />

                <SectionCard :title="t('Today’s plan')" :icon="CalendarDays">
                    <template #action>
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            :aria-label="t('New event')"
                            @click="openEvent(null)"
                        >
                            <CalendarPlus />
                        </Button>
                    </template>
                    <div v-if="today.events.length" class="-mx-2">
                        <EventListItem
                            v-for="event in today.events"
                            :key="event.id"
                            :event="event"
                            :day="today.date"
                            @open="openEvent"
                        />
                    </div>
                    <p v-else class="text-sm text-muted-foreground">
                        {{ t('No events today.') }}
                    </p>
                </SectionCard>

                <!-- On small screens reminders come right after today's plan. -->
                <SectionCard
                    v-if="today.alerts.length"
                    :title="t('Keep in mind')"
                    class="xl:hidden"
                >
                    <AlertList :alerts="today.alerts" />
                </SectionCard>

                <SectionCard :title="t('Pending')" :icon="CheckSquare">
                    <template #action>
                        <Link
                            :href="tasksIndex()"
                            class="text-xs font-medium text-muted-foreground hover:text-foreground"
                        >
                            {{ t('All tasks') }}
                        </Link>
                    </template>
                    <div class="space-y-2">
                        <div v-if="today.tasks.length" class="-mx-2">
                            <TaskRow
                                v-for="task in today.tasks"
                                :key="task.id"
                                :task="task"
                                :today="today.date"
                                @edit="openTask"
                            />
                        </div>
                        <QuickAddTask :due-date="today.date" />
                    </div>
                </SectionCard>
            </div>

            <div class="space-y-5">
                <SectionCard
                    v-if="today.alerts.length"
                    :title="t('Keep in mind')"
                    class="hidden xl:block"
                >
                    <AlertList :alerts="today.alerts" />
                </SectionCard>

                <SectionCard
                    v-if="today.health"
                    :title="t('Health')"
                    :icon="HeartPulse"
                >
                    <HealthSnapshot
                        :health="today.health"
                        :today="today.date"
                    />
                </SectionCard>

                <SectionCard :title="t('Coming up')" :icon="Compass">
                    <UpcomingList
                        v-if="today.upcoming.length"
                        :items="today.upcoming"
                        :today="today.date"
                    />
                    <p v-else class="text-sm text-muted-foreground">
                        {{ t('Nothing in the next two weeks.') }}
                    </p>
                </SectionCard>
            </div>
        </div>

        <EventFormDialog
            v-model:open="eventDialogOpen"
            :event="activeEvent"
            :categories="eventCategories"
            :default-date="today.date"
        />
        <TaskFormDialog
            v-model:open="taskDialogOpen"
            :task="activeTask"
            :options="taskOptions"
        />
    </PageShell>
</template>
