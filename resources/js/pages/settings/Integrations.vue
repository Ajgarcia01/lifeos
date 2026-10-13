<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import GoogleCalendarCard from '@/components/settings/GoogleCalendarCard.vue';
import type { GoogleIntegration } from '@/components/settings/GoogleCalendarCard.vue';
import { useI18n } from '@/composables/useI18n';
import { edit } from '@/routes/integrations';

defineProps<{
    google: GoogleIntegration;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Integrations', href: edit() }],
    },
});

const { t } = useI18n();
</script>

<template>
    <Head :title="t('Integrations')" />

    <h1 class="sr-only">{{ t('Integrations') }}</h1>

    <div class="space-y-6">
        <Heading
            variant="small"
            :title="t('Integrations')"
            :description="
                t(
                    'Connect Life OS with other services. Everything keeps working without them.',
                )
            "
        />

        <GoogleCalendarCard :integration="google" />
    </div>
</template>
