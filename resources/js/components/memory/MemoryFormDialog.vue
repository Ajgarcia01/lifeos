<script setup lang="ts">
import { toRef } from 'vue';
import FormDialog from '@/components/app/FormDialog.vue';
import FormField from '@/components/app/FormField.vue';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { useI18n } from '@/composables/useI18n';
import { useResourceForm } from '@/composables/useResourceForm';
import { destroy, store, update } from '@/routes/memory';
import type { Memory } from '@/types';

const props = defineProps<{
    memory?: Memory | null;
    categories: string[];
}>();

const open = defineModel<boolean>('open', { default: false });

const { t } = useI18n();

const { form, submitTo } = useResourceForm(toRef(open), () => ({
    title: props.memory?.title ?? null,
    content: props.memory?.content ?? '',
    category: props.memory?.category ?? null,
    happened_on: props.memory?.happened_on ?? null,
    // Edited as comma-separated text, sent as a list.
    tags: (props.memory?.tags ?? []).map((tag) => tag.name).join(', '),
}));

function submit() {
    submitTo(props.memory ? update(props.memory.id) : store(), (data) => ({
        ...data,
        tags: data.tags
            .split(',')
            .map((tag) => tag.trim())
            .filter(Boolean),
    }));
}
</script>

<template>
    <FormDialog
        v-model:open="open"
        :title="memory ? t('Edit memory') : t('Remember something')"
        :processing="form.processing"
        :delete-url="memory ? destroy.url(memory.id) : null"
        :delete-title="t('Delete this memory?')"
        @submit="submit"
    >
        <FormField
            :label="t('What do you want to remember?')"
            for="memory-content"
            :error="form.errors.content"
        >
            <Textarea
                id="memory-content"
                v-model="form.content"
                rows="4"
                required
                maxlength="10000"
                :placeholder="
                    t('e.g. At Casa Lucio, ask for the eggs without much salt.')
                "
            />
        </FormField>

        <FormField
            :label="t('Title')"
            for="memory-title"
            :error="form.errors.title"
            optional
        >
            <Input id="memory-title" v-model="form.title" maxlength="255" />
        </FormField>

        <div class="grid grid-cols-2 gap-3">
            <FormField
                :label="t('Category')"
                for="memory-category"
                :error="form.errors.category"
                optional
            >
                <Input
                    id="memory-category"
                    v-model="form.category"
                    maxlength="50"
                    list="memory-categories"
                    :placeholder="t('e.g. Food')"
                />
                <datalist id="memory-categories">
                    <option
                        v-for="category in categories"
                        :key="category"
                        :value="category"
                    />
                </datalist>
            </FormField>
            <FormField
                :label="t('When')"
                for="memory-date"
                :error="form.errors.happened_on"
                optional
            >
                <Input
                    id="memory-date"
                    v-model="form.happened_on"
                    type="date"
                />
            </FormField>
        </div>

        <FormField
            :label="t('Tags')"
            for="memory-tags"
            :error="
                form.errors.tags ??
                (form.errors as Record<string, string | undefined>)['tags.0']
            "
            :hint="t('Separate with commas, e.g. restaurants, Madrid')"
            optional
        >
            <Input id="memory-tags" v-model="form.tags" autocomplete="off" />
        </FormField>
    </FormDialog>
</template>
