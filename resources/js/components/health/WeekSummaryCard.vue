<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import { useFormat } from '@/composables/useFormat';
import { useI18n } from '@/composables/useI18n';
import { weeklyTarget } from '@/routes/health';
import type { WeekSummary } from '@/types';

const props = defineProps<{ week: WeekSummary }>();

const { t } = useI18n();
const { distance, duration, friendlyDate } = useFormat();

const target = ref<number | null>(props.week.target);
watch(
    () => props.week.target,
    (value) => (target.value = value),
);

const targetOptions = computed(() =>
    Array.from({ length: 14 }, (_, index) => ({
        value: index + 1,
        label: String(index + 1),
    })),
);

const progress = computed(() =>
    props.week.target
        ? Math.min(
              100,
              Math.round((props.week.sessions / props.week.target) * 100),
          )
        : null,
);

function saveTarget(value: string | number | null | undefined) {
    router.put(
        weeklyTarget.url(),
        { weekly_workout_target: value ? Number(value) : null },
        { preserveScroll: true },
    );
}

const range = computed(
    () =>
        `${friendlyDate(props.week.start, { day: 'numeric', month: 'short' })} – ${friendlyDate(props.week.end, { day: 'numeric', month: 'short' })}`,
);
</script>

<template>
    <section class="rounded-2xl border bg-card p-4 shadow-xs md:p-5">
        <header class="mb-4 flex items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold">{{ t('This week') }}</h2>
                <p class="text-xs text-muted-foreground">{{ range }}</p>
            </div>
            <label
                class="flex items-center gap-2 text-xs text-muted-foreground"
            >
                {{ t('Weekly target') }}
                <NativeSelect
                    v-model="target"
                    class="w-24"
                    :options="targetOptions"
                    :placeholder="t('None')"
                    @update:model-value="saveTarget"
                />
            </label>
        </header>

        <div class="grid grid-cols-3 gap-3 text-center">
            <div class="rounded-xl bg-muted/50 p-3">
                <p class="text-2xl font-semibold tabular-nums">
                    {{ week.sessions
                    }}<span
                        v-if="week.target"
                        class="text-base font-normal text-muted-foreground"
                        >/{{ week.target }}</span
                    >
                </p>
                <p class="text-xs text-muted-foreground">{{ t('Sessions') }}</p>
            </div>
            <div class="rounded-xl bg-muted/50 p-3">
                <p class="text-2xl font-semibold tabular-nums">
                    {{ distance(week.distance_km) }}
                </p>
                <p class="text-xs text-muted-foreground">{{ t('Distance') }}</p>
            </div>
            <div class="rounded-xl bg-muted/50 p-3">
                <p class="text-2xl font-semibold tabular-nums">
                    {{ duration(week.duration_seconds) || '0 min' }}
                </p>
                <p class="text-xs text-muted-foreground">{{ t('Time') }}</p>
            </div>
        </div>

        <div
            v-if="progress !== null"
            class="mt-4 h-1.5 overflow-hidden rounded-full bg-muted"
            role="progressbar"
            :aria-valuenow="progress"
            aria-valuemin="0"
            aria-valuemax="100"
            :aria-label="t('Weekly target')"
        >
            <div
                class="h-full rounded-full bg-primary transition-all"
                :style="{ width: `${progress}%` }"
            />
        </div>
    </section>
</template>
