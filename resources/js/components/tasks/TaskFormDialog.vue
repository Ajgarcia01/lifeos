<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import FormField from '@/components/app/FormField.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { useI18n } from '@/composables/useI18n';
import { categoryStyle, priorityLabels } from '@/lib/categories';
import { relatedTypeLabels } from '@/lib/relations';
import { destroy, store, update } from '@/routes/tasks';
import type { TaskItem, TaskOptions } from '@/types';

const props = defineProps<{
    task?: TaskItem | null;
    options: TaskOptions;
    /** Prefill for new tasks, e.g. a related trip or a due date. */
    defaults?: Partial<TaskFormData>;
}>();

const open = defineModel<boolean>('open', { default: false });

type TaskFormData = {
    title: string;
    description: string | null;
    due_date: string | null;
    due_time: string | null;
    priority: string;
    category: string;
    related_type: string | null;
    related_id: number | null;
};

const { t } = useI18n();

function initialData(): TaskFormData {
    const task = props.task;

    return {
        title: task?.title ?? '',
        description: task?.description ?? null,
        due_date: task?.due_date ?? null,
        due_time: task?.due_time ?? null,
        priority: task?.priority ?? 'normal',
        category: task?.category ?? 'personal',
        related_type: task?.related?.type ?? null,
        related_id: task?.related?.id ?? null,
        ...(task ? {} : props.defaults),
    };
}

const form = useForm<TaskFormData>(initialData());
const confirmingDelete = ref(false);
const deleting = ref(false);

watch(open, (isOpen) => {
    if (isOpen) {
        form.defaults(initialData());
        form.reset();
        form.clearErrors();
    }
});

const isEditing = computed(() => Boolean(props.task));

const priorityOptions = computed(() =>
    props.options.priorities.map((value) => ({
        value,
        label: t(priorityLabels[value] ?? value),
    })),
);

const categoryOptions = computed(() =>
    props.options.categories.map((value) => ({
        value,
        label: t(categoryStyle(value).label),
    })),
);

const relatedTypeOptions = computed(() =>
    Object.keys(props.options.related)
        .filter(
            (type) =>
                props.options.related[type].length > 0 ||
                props.task?.related?.type === type,
        )
        .map((type) => ({
            value: type,
            label: t(relatedTypeLabels[type] ?? type),
        })),
);

const relatedItemOptions = computed(() => {
    if (!form.related_type) {
        return [];
    }

    const items = [...(props.options.related[form.related_type] ?? [])];
    const current = props.task?.related;

    // Options only list recent records; keep the task's current link selectable.
    if (
        current &&
        current.type === form.related_type &&
        !items.some((item) => item.id === current.id)
    ) {
        items.unshift({ id: current.id, label: current.label });
    }

    return items.map((item) => ({ value: item.id, label: item.label }));
});

watch(
    () => form.related_type,
    (type, previous) => {
        if (previous !== undefined && type !== previous) {
            form.related_id = null;
        }
    },
);

function submit() {
    const options = {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    };

    if (props.task) {
        form.submit(update(props.task.id), options);
    } else {
        form.submit(store(), options);
    }
}

function confirmDelete() {
    if (!props.task) {
        return;
    }

    deleting.value = true;
    router.delete(destroy.url(props.task.id), {
        preserveScroll: true,
        onSuccess: () => {
            confirmingDelete.value = false;
            open.value = false;
        },
        onFinish: () => (deleting.value = false),
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>
                    {{ isEditing ? t('Edit task') : t('New task') }}
                </DialogTitle>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submit">
                <FormField
                    :label="t('Title')"
                    for="task-title"
                    :error="form.errors.title"
                >
                    <Input
                        id="task-title"
                        v-model="form.title"
                        required
                        maxlength="255"
                        :placeholder="t('What do you need to do?')"
                        autocomplete="off"
                    />
                </FormField>

                <div class="grid grid-cols-2 gap-3">
                    <FormField
                        :label="t('Due date')"
                        for="task-due-date"
                        :error="form.errors.due_date"
                        optional
                    >
                        <Input
                            id="task-due-date"
                            v-model="form.due_date"
                            type="date"
                        />
                    </FormField>
                    <FormField
                        :label="t('Time')"
                        for="task-due-time"
                        :error="form.errors.due_time"
                        optional
                    >
                        <Input
                            id="task-due-time"
                            v-model="form.due_time"
                            type="time"
                            :disabled="!form.due_date"
                        />
                    </FormField>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <FormField
                        :label="t('Priority')"
                        for="task-priority"
                        :error="form.errors.priority"
                    >
                        <NativeSelect
                            id="task-priority"
                            v-model="form.priority"
                            :options="priorityOptions"
                        />
                    </FormField>
                    <FormField
                        :label="t('Category')"
                        for="task-category"
                        :error="form.errors.category"
                    >
                        <NativeSelect
                            id="task-category"
                            v-model="form.category"
                            :options="categoryOptions"
                        />
                    </FormField>
                </div>

                <div
                    v-if="relatedTypeOptions.length"
                    class="grid grid-cols-2 gap-3"
                >
                    <FormField
                        :label="t('Related to')"
                        for="task-related-type"
                        :error="form.errors.related_type"
                        optional
                    >
                        <NativeSelect
                            id="task-related-type"
                            v-model="form.related_type"
                            :options="relatedTypeOptions"
                            :placeholder="t('Nothing')"
                        />
                    </FormField>
                    <FormField
                        v-if="form.related_type"
                        :label="t('Item')"
                        for="task-related-id"
                        :error="form.errors.related_id"
                    >
                        <NativeSelect
                            id="task-related-id"
                            v-model="form.related_id"
                            :options="relatedItemOptions"
                            :placeholder="t('Choose…')"
                        />
                    </FormField>
                </div>

                <FormField
                    :label="t('Notes')"
                    for="task-description"
                    :error="form.errors.description"
                    optional
                >
                    <Textarea
                        id="task-description"
                        v-model="form.description"
                        rows="3"
                    />
                </FormField>

                <DialogFooter class="mt-2 gap-2 sm:justify-between">
                    <Button
                        v-if="isEditing"
                        type="button"
                        variant="ghost"
                        class="text-destructive hover:text-destructive"
                        @click="confirmingDelete = true"
                    >
                        <Trash2 />
                        {{ t('Delete') }}
                    </Button>
                    <span v-else />
                    <div class="flex gap-2">
                        <Button
                            type="button"
                            variant="secondary"
                            @click="open = false"
                        >
                            {{ t('Cancel') }}
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            <Spinner v-if="form.processing" />
                            {{ isEditing ? t('Save') : t('Add task') }}
                        </Button>
                    </div>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <ConfirmDialog
        v-model:open="confirmingDelete"
        :title="t('Delete this task?')"
        :description="t('This cannot be undone.')"
        :processing="deleting"
        @confirm="confirmDelete"
    />
</template>
