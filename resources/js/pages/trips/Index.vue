<script setup lang="ts">
import { Plane, Plus } from '@lucide/vue';
import { ref } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageShell from '@/components/app/PageShell.vue';
import TripCard from '@/components/trips/TripCard.vue';
import TripFormDialog from '@/components/trips/TripFormDialog.vue';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';
import { index } from '@/routes/trips';
import type { Trip } from '@/types';

defineProps<{
    today: string;
    current: Trip[];
    past: Trip[];
    cancelled: Trip[];
    statuses: string[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Trips', href: index() }] },
});

const { t } = useI18n();

const open = ref(false);
</script>

<template>
    <PageShell
        :title="t('Trips')"
        :description="t('Getaways, holidays and plans with their bookings.')"
    >
        <template #actions>
            <Button @click="open = true">
                <Plus />
                {{ t('New trip') }}
            </Button>
        </template>

        <div class="space-y-8">
            <section>
                <h2 class="mb-3 text-sm font-semibold text-muted-foreground">
                    {{ t('Coming up') }}
                </h2>
                <div v-if="current.length" class="grid gap-3 sm:grid-cols-2">
                    <TripCard
                        v-for="trip in current"
                        :key="trip.id"
                        :trip="trip"
                        :today="today"
                    />
                </div>
                <EmptyState
                    v-else
                    :icon="Plane"
                    :title="t('No trips planned')"
                    :description="
                        t(
                            'Create a trip to keep flights, hotels and plans together.',
                        )
                    "
                >
                    <Button variant="outline" @click="open = true">
                        <Plus />
                        {{ t('New trip') }}
                    </Button>
                </EmptyState>
            </section>

            <section v-if="past.length">
                <h2 class="mb-3 text-sm font-semibold text-muted-foreground">
                    {{ t('Past trips') }}
                </h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <TripCard
                        v-for="trip in past"
                        :key="trip.id"
                        :trip="trip"
                        :today="today"
                    />
                </div>
            </section>

            <details v-if="cancelled.length">
                <summary
                    class="cursor-pointer text-sm font-semibold text-muted-foreground select-none"
                >
                    {{ t('Cancelled') }} ({{ cancelled.length }})
                </summary>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <TripCard
                        v-for="trip in cancelled"
                        :key="trip.id"
                        :trip="trip"
                        :today="today"
                    />
                </div>
            </details>
        </div>

        <TripFormDialog
            v-model:open="open"
            :statuses="statuses"
            :today="today"
        />
    </PageShell>
</template>
