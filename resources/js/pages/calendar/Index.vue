<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CalendarDays, ChevronLeft, ChevronRight, Plus } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageShell from '@/components/app/PageShell.vue';
import SectionCard from '@/components/app/SectionCard.vue';
import EventFormDialog from '@/components/calendar/EventFormDialog.vue';
import EventListItem from '@/components/calendar/EventListItem.vue';
import MonthGrid from '@/components/calendar/MonthGrid.vue';
import { Button } from '@/components/ui/button';
import { useFormat } from '@/composables/useFormat';
import { useI18n } from '@/composables/useI18n';
import { addMonths, monthTitle } from '@/lib/dates';
import { calendar } from '@/routes';
import { edit as editIntegrations } from '@/routes/integrations';
import type { EventItem } from '@/types';

const props = defineProps<{
    month: string;
    today: string;
    range: { start: string; end: string };
    events: EventItem[];
    categories: string[];
    hasGoogleAccount: boolean;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Calendar', href: calendar() }] },
});

const { t } = useI18n();
const { intlLocale, longDate } = useFormat();

const selectedDay = ref<string | null>(
    props.today.startsWith(props.month) ? props.today : `${props.month}-01`,
);

watch(
    () => props.month,
    (month) => {
        selectedDay.value = props.today.startsWith(month)
            ? props.today
            : `${month}-01`;
    },
);

const title = computed(() => monthTitle(props.month, intlLocale.value));

const selectedEvents = computed(() =>
    selectedDay.value
        ? props.events.filter(
              (event) =>
                  event.start_date <= selectedDay.value! &&
                  event.end_date >= selectedDay.value!,
          )
        : [],
);

const dialogOpen = ref(false);
const activeEvent = ref<EventItem | null>(null);

function openCreate() {
    activeEvent.value = null;
    dialogOpen.value = true;
}

function openEvent(event: EventItem) {
    activeEvent.value = event;
    dialogOpen.value = true;
}
</script>

<template>
    <PageShell :title="t('Calendar')" width="wide">
        <template #eyebrow>
            <p class="text-sm text-muted-foreground first-letter:uppercase">
                {{ title }}
            </p>
        </template>

        <template #actions>
            <div class="flex items-center gap-1">
                <Button variant="outline" size="icon" as-child>
                    <Link
                        :href="
                            calendar({ query: { month: addMonths(month, -1) } })
                        "
                        preserve-scroll
                        :aria-label="t('Previous month')"
                    >
                        <ChevronLeft />
                    </Link>
                </Button>
                <Button variant="outline" as-child>
                    <Link :href="calendar()" preserve-scroll>
                        {{ t('Today') }}
                    </Link>
                </Button>
                <Button variant="outline" size="icon" as-child>
                    <Link
                        :href="
                            calendar({ query: { month: addMonths(month, 1) } })
                        "
                        preserve-scroll
                        :aria-label="t('Next month')"
                    >
                        <ChevronRight />
                    </Link>
                </Button>
            </div>
            <Button @click="openCreate">
                <Plus />
                {{ t('New event') }}
            </Button>
        </template>

        <div class="grid gap-6 xl:grid-cols-[1fr_20rem]">
            <div class="min-w-0 space-y-2">
                <MonthGrid
                    :month="month"
                    :range="range"
                    :today="today"
                    :events="events"
                    :selected-day="selectedDay"
                    @select-day="(day) => (selectedDay = day)"
                    @open-event="openEvent"
                />
                <p
                    v-if="!hasGoogleAccount"
                    class="text-xs text-muted-foreground"
                >
                    <Link
                        :href="editIntegrations()"
                        class="underline-offset-4 hover:text-foreground hover:underline"
                    >
                        {{ t('Connect Google Calendar') }}
                    </Link>
                    {{ t('to see those events here too.') }}
                </p>
            </div>

            <SectionCard
                v-if="selectedDay"
                :title="longDate(selectedDay)"
                class="self-start"
            >
                <template #action>
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="t('Add event on this day')"
                        @click="openCreate"
                    >
                        <Plus />
                    </Button>
                </template>
                <div v-if="selectedEvents.length" class="-mx-2">
                    <EventListItem
                        v-for="event in selectedEvents"
                        :key="event.id"
                        :event="event"
                        :day="selectedDay"
                        @open="openEvent"
                    />
                </div>
                <EmptyState
                    v-else
                    compact
                    :icon="CalendarDays"
                    :title="t('Nothing planned')"
                />
            </SectionCard>
        </div>

        <EventFormDialog
            v-model:open="dialogOpen"
            :event="activeEvent"
            :categories="categories"
            :default-date="selectedDay"
        />
    </PageShell>
</template>
