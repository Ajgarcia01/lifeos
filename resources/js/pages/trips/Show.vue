<script setup lang="ts">
import {
    CalendarRange,
    CheckSquare,
    ListPlus,
    MapPin,
    Pencil,
    Plus,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageShell from '@/components/app/PageShell.vue';
import SectionCard from '@/components/app/SectionCard.vue';
import TaskFormDialog from '@/components/tasks/TaskFormDialog.vue';
import TaskRow from '@/components/tasks/TaskRow.vue';
import TripFormDialog from '@/components/trips/TripFormDialog.vue';
import TripItemFormDialog from '@/components/trips/TripItemFormDialog.vue';
import TripItemRow from '@/components/trips/TripItemRow.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useFormat } from '@/composables/useFormat';
import { useI18n } from '@/composables/useI18n';
import { tripStatusLabels } from '@/lib/trips';
import { index } from '@/routes/trips';
import type { TaskItem, TaskOptions, Trip, TripItem } from '@/types';

const props = defineProps<{
    today: string;
    trip: Trip;
    items: TripItem[];
    tasks: TaskItem[];
    itemTypes: string[];
    statuses: string[];
    taskOptions: TaskOptions;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Trips', href: index() }] },
});

const { t } = useI18n();
const { longDate, friendlyDate } = useFormat();

const dates = computed(
    () =>
        `${friendlyDate(props.trip.starts_on, { day: 'numeric', month: 'long' })} – ${friendlyDate(props.trip.ends_on, { day: 'numeric', month: 'long', year: 'numeric' })}`,
);

/** Items grouped by local start day; undated items go last. */
const timeline = computed(() => {
    const groups = new Map<string, TripItem[]>();

    for (const item of props.items) {
        const key = item.start_date ?? '';
        groups.set(key, [...(groups.get(key) ?? []), item]);
    }

    return [...groups.entries()].map(([day, items]) => ({ day, items }));
});

const tripOpen = ref(false);
const itemOpen = ref(false);
const activeItem = ref<TripItem | null>(null);
const taskOpen = ref(false);
const activeTask = ref<TaskItem | null>(null);

function openItem(item: TripItem | null = null) {
    activeItem.value = item;
    itemOpen.value = true;
}

function openTask(task: TaskItem | null = null) {
    activeTask.value = task;
    taskOpen.value = true;
}
</script>

<template>
    <PageShell :title="trip.name" :head-title="trip.name">
        <template #eyebrow>
            <div
                class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted-foreground"
            >
                <span class="inline-flex items-center gap-1">
                    <MapPin class="size-3.5" />
                    {{ trip.destination }}
                </span>
                <span class="inline-flex items-center gap-1">
                    <CalendarRange class="size-3.5" />
                    {{ dates }} · {{ t(':count days', { count: trip.days }) }}
                </span>
                <Badge variant="secondary">
                    {{ t(tripStatusLabels[trip.status] ?? trip.status) }}
                </Badge>
            </div>
        </template>

        <template #actions>
            <Button variant="outline" @click="tripOpen = true">
                <Pencil />
                {{ t('Edit') }}
            </Button>
            <Button @click="openItem()">
                <ListPlus />
                {{ t('Add booking') }}
            </Button>
        </template>

        <p
            v-if="trip.description"
            class="-mt-2 mb-6 whitespace-pre-line text-muted-foreground"
        >
            {{ trip.description }}
        </p>

        <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
            <SectionCard :title="t('Itinerary')">
                <div v-if="items.length" class="space-y-4">
                    <div v-for="group in timeline" :key="group.day">
                        <h3
                            class="mb-1 px-2 text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                        >
                            {{
                                group.day
                                    ? longDate(group.day)
                                    : t('No date yet')
                            }}
                        </h3>
                        <div class="-mx-2">
                            <TripItemRow
                                v-for="item in group.items"
                                :key="item.id"
                                :item="item"
                                @edit="openItem"
                            />
                        </div>
                    </div>
                </div>
                <EmptyState
                    v-else
                    compact
                    :icon="ListPlus"
                    :title="t('Nothing booked yet')"
                    :description="
                        t('Add flights, accommodation, tickets or restaurants.')
                    "
                >
                    <Button variant="outline" size="sm" @click="openItem()">
                        <Plus />
                        {{ t('Add booking') }}
                    </Button>
                </EmptyState>
            </SectionCard>

            <SectionCard
                :title="t('To do for this trip')"
                :icon="CheckSquare"
                class="self-start"
            >
                <template #action>
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="t('New task')"
                        @click="openTask()"
                    >
                        <Plus />
                    </Button>
                </template>
                <div v-if="tasks.length" class="-mx-2">
                    <TaskRow
                        v-for="task in tasks"
                        :key="task.id"
                        :task="task"
                        :today="today"
                        @edit="openTask"
                    />
                </div>
                <p v-else class="text-sm text-muted-foreground">
                    {{ t('Passport, check-in, insurance… add what you need.') }}
                </p>
            </SectionCard>
        </div>

        <TripFormDialog
            v-model:open="tripOpen"
            :trip="trip"
            :statuses="statuses"
            :today="today"
        />
        <TripItemFormDialog
            v-model:open="itemOpen"
            :trip="trip"
            :item="activeItem"
            :types="itemTypes"
        />
        <TaskFormDialog
            v-model:open="taskOpen"
            :task="activeTask"
            :options="taskOptions"
            :defaults="{
                related_type: 'trip',
                related_id: trip.id,
                category: 'travel',
            }"
        />
    </PageShell>
</template>
