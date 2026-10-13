<script setup lang="ts">
import { computed } from 'vue';
import { useFormat } from '@/composables/useFormat';
import { useI18n } from '@/composables/useI18n';
import { categoryStyle, googleStyle } from '@/lib/categories';
import { dayOfMonth, eachDay, weekdayNames } from '@/lib/dates';
import type { EventItem } from '@/types';

const props = defineProps<{
    month: string;
    range: { start: string; end: string };
    today: string;
    events: EventItem[];
    selectedDay: string | null;
}>();

const emit = defineEmits<{
    'select-day': [day: string];
    'open-event': [event: EventItem];
}>();

const { t } = useI18n();
const { preferences, intlLocale, longDate } = useFormat();

const weekdays = computed(() =>
    weekdayNames(intlLocale.value, preferences.value.week_starts_on),
);

const days = computed(() => eachDay(props.range.start, props.range.end));

const eventsByDay = computed(() => {
    const map = new Map<string, EventItem[]>();

    for (const event of props.events) {
        for (const day of eachDay(event.start_date, event.end_date)) {
            if (day < props.range.start || day > props.range.end) {
                continue;
            }

            map.set(day, [...(map.get(day) ?? []), event]);
        }
    }

    return map;
});

function styleFor(event: EventItem) {
    return event.source === 'google'
        ? googleStyle
        : categoryStyle(event.category);
}

function dayEvents(day: string): EventItem[] {
    return eventsByDay.value.get(day) ?? [];
}

function dayLabel(day: string): string {
    const count = dayEvents(day).length;

    return count
        ? `${longDate(day)}, ${t(':count events', { count })}`
        : longDate(day);
}
</script>

<template>
    <div class="overflow-hidden rounded-2xl border bg-card shadow-xs">
        <div
            class="grid grid-cols-7 border-b bg-muted/40 text-center text-xs font-medium text-muted-foreground"
            aria-hidden="true"
        >
            <div v-for="name in weekdays" :key="name" class="py-2 capitalize">
                {{ name }}
            </div>
        </div>

        <div class="grid grid-cols-7">
            <div
                v-for="day in days"
                :key="day"
                class="relative flex min-h-14 flex-col items-stretch border-r border-b p-1 transition-colors last:border-r-0 hover:bg-muted/40 md:min-h-28 md:p-1.5 [&:nth-child(7n)]:border-r-0"
                :class="{
                    'bg-muted/20 text-muted-foreground': !day.startsWith(month),
                    'bg-primary/5': day === selectedDay,
                }"
            >
                <!-- The whole cell selects the day; event pills sit above it as their own buttons. -->
                <button
                    type="button"
                    class="absolute inset-0 focus-visible:z-10 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset"
                    :aria-label="dayLabel(day)"
                    :aria-pressed="day === selectedDay"
                    @click="emit('select-day', day)"
                />
                <span
                    class="pointer-events-none relative mx-auto flex size-7 items-center justify-center rounded-full text-sm tabular-nums md:mx-0"
                    aria-hidden="true"
                    :class="{
                        'bg-primary font-semibold text-primary-foreground':
                            day === today,
                    }"
                >
                    {{ dayOfMonth(day) }}
                </span>

                <!-- Mobile: compact dots -->
                <span
                    v-if="dayEvents(day).length"
                    class="pointer-events-none relative mt-1 flex justify-center gap-0.5 md:hidden"
                    aria-hidden="true"
                >
                    <span
                        v-for="event in dayEvents(day).slice(0, 3)"
                        :key="event.id"
                        class="size-1.5 rounded-full"
                        :class="styleFor(event).dot"
                    />
                </span>

                <!-- Desktop: event pills -->
                <span class="relative mt-1 hidden flex-col gap-0.5 md:flex">
                    <button
                        v-for="event in dayEvents(day).slice(0, 3)"
                        :key="event.id"
                        type="button"
                        class="z-10 truncate rounded-md px-1.5 py-0.5 text-left text-xs leading-tight focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        :class="styleFor(event).soft"
                        @click="emit('open-event', event)"
                    >
                        {{ event.title }}
                    </button>
                    <span
                        v-if="dayEvents(day).length > 3"
                        class="pointer-events-none px-1.5 text-xs text-muted-foreground"
                    >
                        {{
                            t('+:count more', {
                                count: dayEvents(day).length - 3,
                            })
                        }}
                    </span>
                </span>
            </div>
        </div>
    </div>
</template>
