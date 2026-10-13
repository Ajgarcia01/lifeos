<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Paperclip, X } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import FormDialog from '@/components/app/FormDialog.vue';
import FormField from '@/components/app/FormField.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { useI18n } from '@/composables/useI18n';
import { documentTypes, formatFileSize } from '@/lib/documents';
import { destroy, store, update } from '@/routes/documents';
import type { PersonalDocument } from '@/types';

const props = defineProps<{
    document?: PersonalDocument | null;
    types: string[];
    defaultReminderDays: number;
    maxFileKb: number;
}>();

const open = defineModel<boolean>('open', { default: false });

const { t } = useI18n();

type DocumentForm = {
    name: string;
    type: string;
    identifier: string | null;
    issued_on: string | null;
    expires_on: string | null;
    reminder_days_before: number | null;
    notes: string | null;
    file: File | null;
    remove_file: boolean;
    remove_identifier: boolean;
};

function initial(): DocumentForm {
    const document = props.document;

    return {
        name: document?.name ?? '',
        type: document?.type ?? 'passport',
        // Write-only: leaving it empty keeps the stored identifier.
        identifier: null,
        issued_on: document?.issued_on ?? null,
        expires_on: document?.expires_on ?? null,
        reminder_days_before: document?.reminder_days_before ?? null,
        notes: document?.notes ?? null,
        file: null,
        remove_file: false,
        remove_identifier: false,
    };
}

const form = useForm<DocumentForm>(initial());
const fileInput = ref<HTMLInputElement | null>(null);

watch(open, (isOpen) => {
    if (isOpen) {
        form.defaults(initial());
        form.reset();
        form.clearErrors();
    }
});

const typeOptions = computed(() =>
    props.types.map((value) => ({
        value,
        label: t(documentTypes[value]?.label ?? value),
    })),
);

const currentFile = computed(() =>
    form.remove_file ? null : (props.document?.file ?? null),
);

function pickFile(event: Event) {
    const input = event.target as HTMLInputElement;
    form.file = input.files?.[0] ?? null;
    form.remove_file = false;
}

function clearFile() {
    form.file = null;

    if (fileInput.value) {
        fileInput.value.value = '';
    }
}

function submit() {
    const options = {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => (open.value = false),
    };

    if (props.document) {
        // Files cannot travel in a real PUT request; Laravel reads the spoofed method.
        form.transform((data) => ({ ...data, _method: 'put' })).post(
            update.url(props.document.id),
            options,
        );
    } else {
        form.transform((data) => data).post(store.url(), options);
    }
}
</script>

<template>
    <FormDialog
        v-model:open="open"
        :title="document ? t('Edit document') : t('New document')"
        :processing="form.processing"
        :delete-url="document ? destroy.url(document.id) : null"
        :delete-title="t('Delete this document?')"
        :delete-description="
            t('The attached file will be deleted too. This cannot be undone.')
        "
        @submit="submit"
    >
        <div class="grid grid-cols-2 gap-3">
            <FormField
                :label="t('Name')"
                for="document-name"
                :error="form.errors.name"
            >
                <Input
                    id="document-name"
                    v-model="form.name"
                    required
                    maxlength="255"
                    :placeholder="t('e.g. Passport')"
                />
            </FormField>
            <FormField
                :label="t('Type')"
                for="document-type"
                :error="form.errors.type"
            >
                <NativeSelect
                    id="document-type"
                    v-model="form.type"
                    :options="typeOptions"
                />
            </FormField>
        </div>

        <FormField
            :label="t('Number / identifier')"
            for="document-identifier"
            :error="form.errors.identifier"
            :hint="t('Stored encrypted. Only add it if you really need it.')"
            optional
        >
            <Input
                id="document-identifier"
                v-model="form.identifier"
                maxlength="100"
                autocomplete="off"
                :disabled="form.remove_identifier"
                :placeholder="
                    document?.identifier_masked
                        ? t('Saved: :value · type to replace', {
                              value: document.identifier_masked,
                          })
                        : undefined
                "
            />
            <Label
                v-if="document?.identifier_masked"
                for="document-remove-identifier"
                class="font-normal text-muted-foreground"
            >
                <Checkbox
                    id="document-remove-identifier"
                    v-model="form.remove_identifier"
                />
                {{ t('Remove the saved identifier') }}
            </Label>
        </FormField>

        <div class="grid grid-cols-2 gap-3">
            <FormField
                :label="t('Issued')"
                for="document-issued"
                :error="form.errors.issued_on"
                optional
            >
                <Input
                    id="document-issued"
                    v-model="form.issued_on"
                    type="date"
                />
            </FormField>
            <FormField
                :label="t('Expires')"
                for="document-expires"
                :error="form.errors.expires_on"
                optional
            >
                <Input
                    id="document-expires"
                    v-model="form.expires_on"
                    type="date"
                    :min="form.issued_on ?? undefined"
                />
            </FormField>
        </div>

        <FormField
            v-if="form.expires_on"
            :label="t('Remind me (days before)')"
            for="document-reminder"
            :error="form.errors.reminder_days_before"
            :hint="t('Default: :days days', { days: defaultReminderDays })"
            optional
        >
            <Input
                id="document-reminder"
                v-model="form.reminder_days_before"
                type="number"
                inputmode="numeric"
                min="0"
                max="365"
                class="max-w-32"
            />
        </FormField>

        <FormField
            :label="t('File')"
            for="document-file"
            :error="form.errors.file"
            :hint="
                t('PDF or image, up to :size MB. Stored privately.', {
                    size: Math.round(maxFileKb / 1024),
                })
            "
            optional
        >
            <div
                v-if="currentFile && !form.file"
                class="flex items-center gap-2 rounded-md border px-3 py-2 text-sm"
            >
                <Paperclip class="size-4 shrink-0 text-muted-foreground" />
                <span class="min-w-0 flex-1 truncate">
                    {{ currentFile.name }}
                </span>
                <span class="text-xs text-muted-foreground">
                    {{ formatFileSize(currentFile.size) }}
                </span>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    :aria-label="t('Remove file')"
                    @click="form.remove_file = true"
                >
                    <X />
                </Button>
            </div>
            <div v-else class="flex items-center gap-2">
                <input
                    id="document-file"
                    ref="fileInput"
                    type="file"
                    accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/*"
                    class="block w-full text-sm file:mr-3 file:rounded-md file:border-0 file:bg-secondary file:px-3 file:py-1.5 file:text-sm file:font-medium"
                    @change="pickFile"
                />
                <Button
                    v-if="form.file"
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    :aria-label="t('Remove file')"
                    @click="clearFile"
                >
                    <X />
                </Button>
            </div>
            <progress
                v-if="form.progress"
                :value="form.progress.percentage"
                max="100"
                class="h-1 w-full"
            />
        </FormField>

        <FormField
            :label="t('Notes')"
            for="document-notes"
            :error="form.errors.notes"
            optional
        >
            <Textarea id="document-notes" v-model="form.notes" rows="2" />
        </FormField>
    </FormDialog>
</template>
