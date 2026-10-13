<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { useI18n } from '@/composables/useI18n';
import { store } from '@/routes/tasks';

const props = defineProps<{
    /** Due date given to quickly added tasks (e.g. today), or none. */
    dueDate?: string | null;
}>();

const { t } = useI18n();

const form = useForm({
    title: '',
    description: null as string | null,
    due_date: props.dueDate ?? null,
    due_time: null as string | null,
    priority: 'normal',
    category: 'personal',
    related_type: null as string | null,
    related_id: null as number | null,
});

function submit() {
    if (!form.title.trim()) {
        return;
    }

    form.submit(store(), {
        preserveScroll: true,
        onSuccess: () => form.reset('title'),
    });
}
</script>

<template>
    <form @submit.prevent="submit">
        <label
            class="flex items-center gap-3 rounded-xl border border-dashed px-3 py-2.5 transition-colors focus-within:border-ring focus-within:bg-card"
        >
            <Plus class="size-4 shrink-0 text-muted-foreground" />
            <span class="sr-only">{{ t('Add a task') }}</span>
            <input
                v-model="form.title"
                type="text"
                maxlength="255"
                class="min-w-0 flex-1 bg-transparent text-sm outline-none placeholder:text-muted-foreground"
                :placeholder="t('Add a task and press Enter')"
                :disabled="form.processing"
                data-test="quick-add-task"
            />
        </label>
        <InputError class="mt-1 px-1" :message="form.errors.title" />
    </form>
</template>
