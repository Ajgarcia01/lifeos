<script setup lang="ts">
import { computed, toRef } from 'vue';
import FormDialog from '@/components/app/FormDialog.vue';
import FormField from '@/components/app/FormField.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { useFormat } from '@/composables/useFormat';
import { useI18n } from '@/composables/useI18n';
import { useResourceForm } from '@/composables/useResourceForm';
import { destroy, store, update } from '@/routes/people';
import type { Person } from '@/types';

const props = defineProps<{
    person?: Person | null;
    today: string;
}>();

const open = defineModel<boolean>('open', { default: false });

const { t } = useI18n();
const { intlLocale } = useFormat();

const { form, submitTo } = useResourceForm(toRef(open), () => ({
    name: props.person?.name ?? '',
    relationship: props.person?.relationship ?? null,
    birthday_month: props.person?.birthday_month ?? null,
    birthday_day: props.person?.birthday_day ?? null,
    birth_year: props.person?.birth_year ?? null,
    phone: props.person?.phone ?? null,
    email: props.person?.email ?? null,
    notes: props.person?.notes ?? null,
    last_seen_on: props.person?.last_seen_on ?? null,
}));

const monthOptions = computed(() => {
    const formatter = new Intl.DateTimeFormat(intlLocale.value, {
        month: 'long',
        timeZone: 'UTC',
    });

    return Array.from({ length: 12 }, (_, index) => ({
        value: index + 1,
        label: formatter.format(new Date(Date.UTC(2000, index, 1))),
    }));
});

const dayOptions = computed(() =>
    Array.from({ length: 31 }, (_, index) => ({
        value: index + 1,
        label: String(index + 1),
    })),
);

function submit() {
    submitTo(props.person ? update(props.person.id) : store());
}
</script>

<template>
    <FormDialog
        v-model:open="open"
        :title="person ? t('Edit person') : t('Add someone')"
        :processing="form.processing"
        :delete-url="person ? destroy.url(person.id) : null"
        :delete-title="t('Remove this person?')"
        :delete-description="t('Linked tasks are kept. This cannot be undone.')"
        @submit="submit"
    >
        <div class="grid grid-cols-2 gap-3">
            <FormField
                :label="t('Name')"
                for="person-name"
                :error="form.errors.name"
            >
                <Input
                    id="person-name"
                    v-model="form.name"
                    required
                    maxlength="255"
                />
            </FormField>
            <FormField
                :label="t('Relationship')"
                for="person-relationship"
                :error="form.errors.relationship"
                optional
            >
                <Input
                    id="person-relationship"
                    v-model="form.relationship"
                    maxlength="50"
                    :placeholder="t('e.g. Sister, friend')"
                />
            </FormField>
        </div>

        <fieldset class="grid gap-2">
            <legend class="mb-2 text-sm font-medium">
                {{ t('Birthday') }}
                <span class="ml-1 text-xs font-normal text-muted-foreground">
                    {{ t('Optional · the year can stay empty') }}
                </span>
            </legend>
            <div class="grid grid-cols-[1fr_5rem_6rem] gap-2">
                <NativeSelect
                    v-model="form.birthday_month"
                    :options="monthOptions"
                    :placeholder="t('Month')"
                    :aria-label="t('Month')"
                />
                <NativeSelect
                    v-model="form.birthday_day"
                    :options="dayOptions"
                    :placeholder="t('Day')"
                    :aria-label="t('Day')"
                />
                <Input
                    v-model="form.birth_year"
                    type="number"
                    inputmode="numeric"
                    min="1900"
                    :max="today.slice(0, 4)"
                    :placeholder="t('Year')"
                    :aria-label="t('Year')"
                />
            </div>
            <p
                v-for="error in [
                    form.errors.birthday_month,
                    form.errors.birthday_day,
                    form.errors.birth_year,
                ].filter(Boolean)"
                :key="error"
                class="text-sm text-red-600 dark:text-red-500"
            >
                {{ error }}
            </p>
        </fieldset>

        <div class="grid grid-cols-2 gap-3">
            <FormField
                :label="t('Phone')"
                for="person-phone"
                :error="form.errors.phone"
                optional
            >
                <Input
                    id="person-phone"
                    v-model="form.phone"
                    type="tel"
                    maxlength="50"
                />
            </FormField>
            <FormField
                :label="t('Email')"
                for="person-email"
                :error="form.errors.email"
                optional
            >
                <Input
                    id="person-email"
                    v-model="form.email"
                    type="email"
                    maxlength="255"
                />
            </FormField>
        </div>

        <FormField
            :label="t('Last seen')"
            for="person-last-seen"
            :error="form.errors.last_seen_on"
            optional
        >
            <Input
                id="person-last-seen"
                v-model="form.last_seen_on"
                type="date"
                :max="today"
            />
        </FormField>

        <FormField
            :label="t('Notes')"
            for="person-notes"
            :error="form.errors.notes"
            :hint="t('Gift ideas, favourite food, things to ask about…')"
            optional
        >
            <Textarea id="person-notes" v-model="form.notes" rows="3" />
        </FormField>
    </FormDialog>
</template>
