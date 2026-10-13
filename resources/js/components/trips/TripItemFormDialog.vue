<script setup lang="ts">
import { computed, toRef } from 'vue';
import FormDialog from '@/components/app/FormDialog.vue';
import FormField from '@/components/app/FormField.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { useI18n } from '@/composables/useI18n';
import { useResourceForm } from '@/composables/useResourceForm';
import { tripItemTypes } from '@/lib/trips';
import { destroy, store, update } from '@/routes/trips/items';
import type { Trip, TripItem } from '@/types';

const props = defineProps<{
    trip: Trip;
    item?: TripItem | null;
    types: string[];
}>();

const open = defineModel<boolean>('open', { default: false });

const { t } = useI18n();

const { form, submitTo } = useResourceForm(toRef(open), () => ({
    type: props.item?.type ?? 'flight',
    title: props.item?.title ?? '',
    start_date: props.item ? props.item.start_date : props.trip.starts_on,
    start_time: props.item?.start_time ?? null,
    end_date: props.item?.end_date ?? null,
    end_time: props.item?.end_time ?? null,
    location: props.item?.location ?? null,
    booking_reference: props.item?.booking_reference ?? null,
    url: props.item?.url ?? null,
    notes: props.item?.notes ?? null,
}));

const typeOptions = computed(() =>
    props.types.map((value) => ({
        value,
        label: t(tripItemTypes[value]?.label ?? value),
    })),
);

const outsideTrip = computed(
    () =>
        Boolean(form.start_date) &&
        (form.start_date! < props.trip.starts_on ||
            form.start_date! > props.trip.ends_on),
);

function submit() {
    submitTo(
        props.item
            ? update({ trip: props.trip.id, item: props.item.id })
            : store(props.trip.id),
    );
}
</script>

<template>
    <FormDialog
        v-model:open="open"
        :title="item ? t('Edit reservation') : t('Add to trip')"
        :description="t('Times are local to the destination.')"
        :processing="form.processing"
        :delete-url="
            item ? destroy.url({ trip: trip.id, item: item.id }) : null
        "
        :delete-title="t('Delete this item?')"
        @submit="submit"
    >
        <div class="grid grid-cols-2 gap-3">
            <FormField
                :label="t('Type')"
                for="item-type"
                :error="form.errors.type"
            >
                <NativeSelect
                    id="item-type"
                    v-model="form.type"
                    :options="typeOptions"
                />
            </FormField>
            <FormField
                :label="t('Booking reference')"
                for="item-reference"
                :error="form.errors.booking_reference"
                optional
            >
                <Input
                    id="item-reference"
                    v-model="form.booking_reference"
                    maxlength="100"
                    autocomplete="off"
                />
            </FormField>
        </div>

        <FormField
            :label="t('Title')"
            for="item-title"
            :error="form.errors.title"
        >
            <Input
                id="item-title"
                v-model="form.title"
                required
                maxlength="255"
                :placeholder="t('e.g. Flight IB3102 to Lisbon')"
            />
        </FormField>

        <div class="grid grid-cols-2 gap-3">
            <FormField
                :label="t('Starts')"
                for="item-start-date"
                :error="form.errors.start_date"
                :hint="outsideTrip ? t('Outside the trip dates') : undefined"
                optional
            >
                <Input
                    id="item-start-date"
                    v-model="form.start_date"
                    type="date"
                />
            </FormField>
            <FormField
                :label="t('Time')"
                for="item-start-time"
                :error="form.errors.start_time"
                optional
            >
                <Input
                    id="item-start-time"
                    v-model="form.start_time"
                    type="time"
                    :disabled="!form.start_date"
                />
            </FormField>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <FormField
                :label="t('Ends')"
                for="item-end-date"
                :error="form.errors.end_date"
                optional
            >
                <Input
                    id="item-end-date"
                    v-model="form.end_date"
                    type="date"
                    :min="form.start_date ?? undefined"
                />
            </FormField>
            <FormField
                :label="t('Time')"
                for="item-end-time"
                :error="form.errors.end_time"
                optional
            >
                <Input
                    id="item-end-time"
                    v-model="form.end_time"
                    type="time"
                    :disabled="!form.end_date"
                />
            </FormField>
        </div>

        <FormField
            :label="t('Location')"
            for="item-location"
            :error="form.errors.location"
            optional
        >
            <Input id="item-location" v-model="form.location" maxlength="255" />
        </FormField>

        <FormField
            :label="t('Link')"
            for="item-url"
            :error="form.errors.url"
            optional
        >
            <Input
                id="item-url"
                v-model="form.url"
                type="url"
                inputmode="url"
                placeholder="https://"
            />
        </FormField>

        <FormField
            :label="t('Notes')"
            for="item-notes"
            :error="form.errors.notes"
            optional
        >
            <Textarea id="item-notes" v-model="form.notes" rows="2" />
        </FormField>
    </FormDialog>
</template>
