<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import PreferencesController from '@/actions/App/Http/Controllers/Settings/PreferencesController';
import FormField from '@/components/app/FormField.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useI18n } from '@/composables/useI18n';
import { edit } from '@/routes/preferences';

type PreferencesForm = {
    timezone: string;
    locale: string;
    date_format: string;
    week_starts_on: number;
    units: string;
    daily_summary_enabled: boolean;
    daily_summary_time: string | null;
    document_reminders_enabled: boolean;
    birthday_reminders_enabled: boolean;
    trip_reminders_enabled: boolean;
};

const props = defineProps<{
    preferences: PreferencesForm;
    options: {
        timezones: string[];
        locales: { value: string; label: string }[];
        dateFormats: string[];
        units: string[];
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Preferences', href: edit() }],
    },
});

const { t } = useI18n();

const form = useForm<PreferencesForm>({ ...props.preferences });

const timezoneOptions = computed(() =>
    props.options.timezones.map((zone) => ({
        value: zone,
        label: zone.replaceAll('_', ' '),
    })),
);

const dateFormatExamples: Record<string, string> = {
    'd/m/Y': '31/12/2026',
    'm/d/Y': '12/31/2026',
    'Y-m-d': '2026-12-31',
};

const dateFormatOptions = computed(() =>
    props.options.dateFormats.map((format) => ({
        value: format,
        label: dateFormatExamples[format] ?? format,
    })),
);

const weekStartOptions = computed(() => [
    { value: 1, label: t('Monday') },
    { value: 0, label: t('Sunday') },
    { value: 6, label: t('Saturday') },
]);

const unitOptions = computed(() => [
    { value: 'metric', label: t('Metric (km, kg)') },
    { value: 'imperial', label: t('Imperial (mi, lb)') },
]);

const reminderToggles = computed(() => [
    {
        key: 'document_reminders_enabled' as const,
        label: t('Document expiration reminders'),
    },
    {
        key: 'birthday_reminders_enabled' as const,
        label: t('Birthday reminders'),
    },
    { key: 'trip_reminders_enabled' as const, label: t('Trip reminders') },
]);

function detectTimezone() {
    form.timezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
}

function submit() {
    form.submit(PreferencesController.update(), { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('Preferences')" />

    <h1 class="sr-only">{{ t('Preferences') }}</h1>

    <form class="space-y-10" @submit.prevent="submit">
        <div class="space-y-6">
            <Heading
                variant="small"
                :title="t('Region & language')"
                :description="
                    t('How dates, times and distances are shown to you.')
                "
            />

            <FormField
                :label="t('Timezone')"
                for="timezone"
                :error="form.errors.timezone"
            >
                <div class="flex gap-2">
                    <NativeSelect
                        id="timezone"
                        v-model="form.timezone"
                        class="flex-1"
                        :options="timezoneOptions"
                    />
                    <Button
                        type="button"
                        variant="outline"
                        @click="detectTimezone"
                    >
                        {{ t('Detect') }}
                    </Button>
                </div>
            </FormField>

            <div class="grid gap-6 sm:grid-cols-2">
                <FormField
                    :label="t('Language')"
                    for="locale"
                    :error="form.errors.locale"
                >
                    <NativeSelect
                        id="locale"
                        v-model="form.locale"
                        :options="options.locales"
                    />
                </FormField>

                <FormField
                    :label="t('Date format')"
                    for="date_format"
                    :error="form.errors.date_format"
                >
                    <NativeSelect
                        id="date_format"
                        v-model="form.date_format"
                        :options="dateFormatOptions"
                    />
                </FormField>

                <FormField
                    :label="t('Week starts on')"
                    for="week_starts_on"
                    :error="form.errors.week_starts_on"
                >
                    <NativeSelect
                        id="week_starts_on"
                        v-model="form.week_starts_on"
                        :options="weekStartOptions"
                    />
                </FormField>

                <FormField
                    :label="t('Units')"
                    for="units"
                    :error="form.errors.units"
                >
                    <NativeSelect
                        id="units"
                        v-model="form.units"
                        :options="unitOptions"
                    />
                </FormField>
            </div>
        </div>

        <div class="space-y-6">
            <Heading
                variant="small"
                :title="t('Reminders')"
                :description="
                    t('Choose which reminders appear on your Today screen.')
                "
            />

            <div class="space-y-4">
                <Label
                    v-for="toggle in reminderToggles"
                    :key="toggle.key"
                    :for="toggle.key"
                    class="font-normal"
                >
                    <Checkbox :id="toggle.key" v-model="form[toggle.key]" />
                    {{ toggle.label }}
                </Label>

                <Label for="daily_summary_enabled" class="font-normal">
                    <Checkbox
                        id="daily_summary_enabled"
                        v-model="form.daily_summary_enabled"
                    />
                    {{ t('Daily summary (coming soon)') }}
                </Label>

                <FormField
                    v-if="form.daily_summary_enabled"
                    :label="t('Daily summary time')"
                    for="daily_summary_time"
                    :error="form.errors.daily_summary_time"
                    class="max-w-40"
                >
                    <Input
                        id="daily_summary_time"
                        v-model="form.daily_summary_time"
                        type="time"
                    />
                </FormField>
            </div>
        </div>

        <Button
            type="submit"
            :disabled="form.processing"
            data-test="save-preferences"
        >
            <Spinner v-if="form.processing" />
            {{ t('Save') }}
        </Button>
    </form>
</template>
