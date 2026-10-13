<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { MapPin } from '@lucide/vue';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { useFormat } from '@/composables/useFormat';
import { useI18n } from '@/composables/useI18n';
import { tripStatusLabels } from '@/lib/trips';
import { show } from '@/routes/trips';
import type { Trip } from '@/types';

const props = defineProps<{
    trip: Trip;
    today: string;
}>();

const { t } = useI18n();
const { friendlyDate, relativeDay } = useFormat();

const dates = computed(() => {
    const options: Intl.DateTimeFormatOptions = {
        day: 'numeric',
        month: 'short',
    };

    return `${friendlyDate(props.trip.starts_on, options)} – ${friendlyDate(props.trip.ends_on, { ...options, year: 'numeric' })}`;
});

const when = computed(() => {
    switch (props.trip.phase) {
        case 'ongoing':
            return t('Happening now');
        case 'upcoming':
            return relativeDay(props.trip.starts_on, props.today);
        default:
            return null;
    }
});
</script>

<template>
    <Link
        :href="show(trip.id)"
        class="group flex flex-col gap-3 rounded-2xl border bg-card p-4 shadow-xs transition-colors hover:border-primary/40 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
    >
        <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
                <p class="truncate font-medium">{{ trip.name }}</p>
                <p
                    class="mt-0.5 flex items-center gap-1 text-sm text-muted-foreground"
                >
                    <MapPin class="size-3.5 shrink-0" />
                    <span class="truncate">{{ trip.destination }}</span>
                </p>
            </div>
            <Badge
                v-if="when"
                :variant="trip.phase === 'ongoing' ? 'default' : 'secondary'"
                class="shrink-0"
            >
                {{ when }}
            </Badge>
        </div>
        <div
            class="flex items-center justify-between text-xs text-muted-foreground"
        >
            <span>{{ dates }}</span>
            <span>
                {{ t(tripStatusLabels[trip.status] ?? trip.status) }}
                <template v-if="trip.items_count">
                    · {{ t(':count bookings', { count: trip.items_count }) }}
                </template>
            </span>
        </div>
    </Link>
</template>
