<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Flag, Link2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useFormat } from '@/composables/useFormat';
import { useI18n } from '@/composables/useI18n';
import { complete, reopen } from '@/routes/tasks';
import type { TaskItem } from '@/types';

const props = defineProps<{
    task: TaskItem;
    today: string;
}>();

const emit = defineEmits<{ edit: [task: TaskItem] }>();

const { t } = useI18n();
const { relativeDay } = useFormat();

const pending = ref(false);
// Optimistic state so the checkbox responds instantly on mobile.
const checked = ref(props.task.completed);
watch(
    () => props.task.completed,
    (value) => (checked.value = value),
);

const dueLabel = computed(() => {
    if (!props.task.due_date) {
        return null;
    }

    const day = relativeDay(props.task.due_date, props.today);

    return props.task.due_time ? `${day} · ${props.task.due_time}` : day;
});

function toggle() {
    if (pending.value) {
        return;
    }

    checked.value = !checked.value;
    pending.value = true;

    const url = checked.value
        ? complete.url(props.task.id)
        : reopen.url(props.task.id);

    router.patch(
        url,
        {},
        {
            preserveScroll: true,
            onError: () => (checked.value = !checked.value),
            onFinish: () => (pending.value = false),
        },
    );
}
</script>

<template>
    <div
        class="group flex items-start gap-3 rounded-xl px-2 py-2.5 transition-colors hover:bg-muted/60"
        data-test="task-row"
    >
        <button
            type="button"
            role="checkbox"
            :aria-checked="checked"
            :aria-label="
                checked
                    ? t('Mark “:title” as pending', { title: task.title })
                    : t('Complete “:title”', { title: task.title })
            "
            class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full border-2 transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            :class="
                checked
                    ? 'border-primary bg-primary text-primary-foreground'
                    : task.priority === 'high'
                      ? 'border-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10'
                      : 'border-muted-foreground/40 hover:border-primary'
            "
            :disabled="pending"
            @click="toggle"
        >
            <svg
                v-if="checked"
                viewBox="0 0 16 16"
                class="size-3"
                aria-hidden="true"
            >
                <path
                    d="M3.5 8.5l3 3 6-7"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                />
            </svg>
        </button>

        <button
            type="button"
            class="min-w-0 flex-1 rounded-md text-left focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            @click="emit('edit', task)"
        >
            <p
                class="text-sm leading-snug"
                :class="{
                    'text-muted-foreground line-through': checked,
                }"
            >
                {{ task.title }}
            </p>
            <div
                v-if="dueLabel || task.related || task.priority === 'high'"
                class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground"
            >
                <span
                    v-if="dueLabel"
                    :class="{
                        'font-medium text-rose-600 dark:text-rose-400':
                            task.overdue && !checked,
                    }"
                >
                    {{ dueLabel }}
                </span>
                <span
                    v-if="task.priority === 'high' && !checked"
                    class="inline-flex items-center gap-1 text-rose-600 dark:text-rose-400"
                >
                    <Flag class="size-3" />
                    {{ t('High') }}
                </span>
                <span
                    v-if="task.related"
                    class="inline-flex items-center gap-1"
                >
                    <Link2 class="size-3" />
                    {{ task.related.label }}
                </span>
            </div>
        </button>
    </div>
</template>
