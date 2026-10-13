<script setup lang="ts">
import { MapPin } from '@lucide/vue';
import { computed } from 'vue';
import { useFormat } from '@/composables/useFormat';
import { useI18n } from '@/composables/useI18n';
import { categoryStyle, googleStyle } from '@/lib/categories';
import type { EventItem } from '@/types';

const props = defineProps<{
    event: EventItem;
    /** The local day this row is shown under, for multi-day events. */
    day?: string;
}>();

const emit = defineEmits<{ open: [event: EventItem] }>();

const { t } = useI18n();
const { time } = useFormat();

const style = computed(() =>
    props.event.source === 'google'
        ? googleStyle
        : categoryStyle(props.event.category),
);

const timeLabel = computed(() => {
    const event = props.event;

    if (event.all_day) {
        return t('All day');
    }

    const day = props.day ?? event.start_date;
    const starts = day === event.start_date ? time(event.starts_at) : null;
    const ends =
        event.ends_at && day === event.end_date ? time(event.ends_at) : null;

    if (starts && ends) {
        return `${starts} – ${ends}`;
    }

    if (starts) {
        return starts;
    }

    return ends ? t('Until :time', { time: ends }) : t('All day');
});
</script>

<template>
    <button
        type="button"
        class="flex w-full items-start gap-3 rounded-xl px-2 py-2.5 text-left transition-colors hover:bg-muted/60 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        @click="emit('open', event)"
    >
        <span
            class="mt-1.5 size-2.5 shrink-0 rounded-full"
            :class="style.dot"
            aria-hidden="true"
        />
        <span class="w-24 shrink-0 text-sm text-muted-foreground tabular-nums">
            {{ timeLabel }}
        </span>
        <span class="min-w-0 flex-1">
            <span class="block text-sm leading-snug font-medium">
                {{ event.title }}
            </span>
            <span
                v-if="event.location || event.source === 'google'"
                class="mt-0.5 flex flex-wrap items-center gap-x-3 text-xs text-muted-foreground"
            >
                <span
                    v-if="event.location"
                    class="inline-flex items-center gap-1"
                >
                    <MapPin class="size-3" />
                    {{ event.location }}
                </span>
                <span v-if="event.source === 'google'">Google Calendar</span>
            </span>
        </span>
    </button>
</template>
