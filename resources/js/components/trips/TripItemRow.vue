<script setup lang="ts">
import { ExternalLink, MapPin } from '@lucide/vue';
import { computed } from 'vue';
import { useFormat } from '@/composables/useFormat';
import { useI18n } from '@/composables/useI18n';
import { tripItemTypes } from '@/lib/trips';
import type { TripItem } from '@/types';

const props = defineProps<{ item: TripItem }>();
const emit = defineEmits<{ edit: [item: TripItem] }>();

const { t } = useI18n();
const { friendlyDate } = useFormat();

const timeLabel = computed(() => {
    const { start_time, end_time, start_date, end_date } = props.item;

    if (end_date && start_date && end_date !== start_date) {
        return `${start_time ?? ''} → ${friendlyDate(end_date, { day: 'numeric', month: 'short' })}${end_time ? ` ${end_time}` : ''}`.trim();
    }

    if (start_time && end_time) {
        return `${start_time} – ${end_time}`;
    }

    return start_time ?? null;
});
</script>

<template>
    <div
        class="flex items-start gap-3 rounded-xl px-2 py-2.5 transition-colors hover:bg-muted/60"
    >
        <span
            class="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary"
        >
            <component
                :is="tripItemTypes[item.type]?.icon"
                class="size-4"
                aria-hidden="true"
            />
        </span>
        <button
            type="button"
            class="min-w-0 flex-1 rounded-md text-left focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            @click="emit('edit', item)"
        >
            <span class="block text-sm font-medium">{{ item.title }}</span>
            <span
                class="mt-0.5 flex flex-wrap gap-x-3 gap-y-0.5 text-xs text-muted-foreground"
            >
                <span v-if="timeLabel" class="tabular-nums">{{
                    timeLabel
                }}</span>
                <span
                    v-if="item.location"
                    class="inline-flex items-center gap-1"
                >
                    <MapPin class="size-3" />
                    {{ item.location }}
                </span>
                <span v-if="item.booking_reference">
                    {{ t('Ref.') }}
                    <span class="font-mono">{{ item.booking_reference }}</span>
                </span>
            </span>
            <span
                v-if="item.notes"
                class="mt-1 block text-xs whitespace-pre-line text-muted-foreground"
            >
                {{ item.notes }}
            </span>
        </button>
        <a
            v-if="item.url"
            :href="item.url"
            target="_blank"
            rel="noopener noreferrer"
            class="rounded-md p-1.5 text-muted-foreground hover:bg-muted hover:text-foreground"
            :aria-label="t('Open booking link')"
        >
            <ExternalLink class="size-4" />
        </a>
    </div>
</template>
