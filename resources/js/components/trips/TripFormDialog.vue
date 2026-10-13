<script setup lang="ts">
import { computed, toRef } from 'vue';
import FormDialog from '@/components/app/FormDialog.vue';
import FormField from '@/components/app/FormField.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { useI18n } from '@/composables/useI18n';
import { useResourceForm } from '@/composables/useResourceForm';
import { tripStatusLabels } from '@/lib/trips';
import { destroy, store, update } from '@/routes/trips';
import type { Trip } from '@/types';

const props = defineProps<{
    trip?: Trip | null;
    statuses: string[];
    today: string;
}>();

const open = defineModel<boolean>('open', { default: false });

const { t } = useI18n();

const { form, submitTo } = useResourceForm(toRef(open), () => ({
    name: props.trip?.name ?? '',
    destination: props.trip?.destination ?? '',
    starts_on: props.trip?.starts_on ?? props.today,
    ends_on: props.trip?.ends_on ?? props.today,
    description: props.trip?.description ?? null,
    status: props.trip?.status ?? 'planned',
}));

const statusOptions = computed(() =>
    props.statuses.map((value) => ({
        value,
        label: t(tripStatusLabels[value] ?? value),
    })),
);

function submit() {
    submitTo(props.trip ? update(props.trip.id) : store());
}
</script>

<template>
    <FormDialog
        v-model:open="open"
        :title="trip ? t('Edit trip') : t('New trip')"
        :submit-label="trip ? t('Save') : t('Create trip')"
        :processing="form.processing"
        :delete-url="trip ? destroy.url(trip.id) : null"
        :delete-title="t('Delete this trip?')"
        :delete-description="
            t(
                'Its reservations will be deleted. Linked tasks are kept. This cannot be undone.',
            )
        "
        @submit="submit"
    >
        <FormField :label="t('Name')" for="trip-name" :error="form.errors.name">
            <Input
                id="trip-name"
                v-model="form.name"
                required
                maxlength="255"
                :placeholder="t('e.g. Weekend in Lisbon')"
            />
        </FormField>

        <FormField
            :label="t('Destination')"
            for="trip-destination"
            :error="form.errors.destination"
        >
            <Input
                id="trip-destination"
                v-model="form.destination"
                required
                maxlength="255"
            />
        </FormField>

        <div class="grid grid-cols-2 gap-3">
            <FormField
                :label="t('From')"
                for="trip-starts"
                :error="form.errors.starts_on"
            >
                <Input
                    id="trip-starts"
                    v-model="form.starts_on"
                    type="date"
                    required
                />
            </FormField>
            <FormField
                :label="t('To')"
                for="trip-ends"
                :error="form.errors.ends_on"
            >
                <Input
                    id="trip-ends"
                    v-model="form.ends_on"
                    type="date"
                    :min="form.starts_on"
                    required
                />
            </FormField>
        </div>

        <FormField
            :label="t('Status')"
            for="trip-status"
            :error="form.errors.status"
        >
            <NativeSelect
                id="trip-status"
                v-model="form.status"
                :options="statusOptions"
            />
        </FormField>

        <FormField
            :label="t('Notes')"
            for="trip-description"
            :error="form.errors.description"
            optional
        >
            <Textarea
                id="trip-description"
                v-model="form.description"
                rows="3"
            />
        </FormField>
    </FormDialog>
</template>
