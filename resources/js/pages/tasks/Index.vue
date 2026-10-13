<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CheckCircle2, ListTodo, Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageShell from '@/components/app/PageShell.vue';
import QuickAddTask from '@/components/tasks/QuickAddTask.vue';
import TaskFormDialog from '@/components/tasks/TaskFormDialog.vue';
import TaskRow from '@/components/tasks/TaskRow.vue';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';
import { index } from '@/routes/tasks';
import type { TaskItem, TaskOptions } from '@/types';

type Filter = 'pending' | 'today' | 'upcoming' | 'someday' | 'completed';

const props = defineProps<{
    filter: Filter;
    today: string;
    tasks: TaskItem[];
    counts: { pending: number; today: number };
    options: TaskOptions;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Tasks', href: index() }] },
});

const { t } = useI18n();

const filters = computed(() => [
    { value: 'pending', label: t('All pending'), count: props.counts.pending },
    { value: 'today', label: t('Today'), count: props.counts.today },
    { value: 'upcoming', label: t('Upcoming'), count: null },
    { value: 'someday', label: t('No date'), count: null },
    { value: 'completed', label: t('Completed'), count: null },
]);

const dialogOpen = ref(false);
const editing = ref<TaskItem | null>(null);

function openCreate() {
    editing.value = null;
    dialogOpen.value = true;
}

function openEdit(task: TaskItem) {
    editing.value = task;
    dialogOpen.value = true;
}

const emptyCopy = computed(() => {
    switch (props.filter) {
        case 'today':
            return t('Nothing due today. Enjoy the calm.');
        case 'upcoming':
            return t('No upcoming tasks with a date.');
        case 'someday':
            return t('No undated tasks.');
        case 'completed':
            return t('Completed tasks will show up here.');
        default:
            return t('Add the first thing you want to remember to do.');
    }
});
</script>

<template>
    <PageShell
        :title="t('Tasks')"
        :description="t('Small personal to-dos, nothing more.')"
    >
        <template #actions>
            <Button @click="openCreate">
                <Plus />
                {{ t('New task') }}
            </Button>
        </template>

        <nav
            class="-mx-4 mb-5 flex gap-2 overflow-x-auto px-4 pb-1 md:mx-0 md:px-0"
            :aria-label="t('Task filters')"
        >
            <Link
                v-for="item in filters"
                :key="item.value"
                :href="index({ query: { filter: item.value } })"
                preserve-scroll
                class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3 py-1.5 text-sm transition-colors"
                :class="
                    filter === item.value
                        ? 'border-primary bg-primary text-primary-foreground'
                        : 'bg-card text-muted-foreground hover:text-foreground'
                "
                :aria-current="filter === item.value ? 'page' : undefined"
            >
                {{ item.label }}
                <span
                    v-if="item.count"
                    class="text-xs"
                    :class="
                        filter === item.value
                            ? 'text-primary-foreground/80'
                            : 'text-muted-foreground'
                    "
                >
                    {{ item.count }}
                </span>
            </Link>
        </nav>

        <div class="space-y-3">
            <QuickAddTask
                v-if="filter !== 'completed'"
                :due-date="filter === 'today' ? today : null"
            />

            <div
                v-if="tasks.length"
                class="rounded-2xl border bg-card p-1.5 shadow-xs"
            >
                <TaskRow
                    v-for="task in tasks"
                    :key="task.id"
                    :task="task"
                    :today="today"
                    @edit="openEdit"
                />
            </div>

            <EmptyState
                v-else
                :icon="filter === 'completed' ? CheckCircle2 : ListTodo"
                :title="t('All clear')"
                :description="emptyCopy"
            />
        </div>

        <TaskFormDialog
            v-model:open="dialogOpen"
            :task="editing"
            :options="options"
        />
    </PageShell>
</template>
