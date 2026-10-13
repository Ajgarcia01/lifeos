<script setup lang="ts">
import { FilePlus, FileText } from '@lucide/vue';
import { computed, ref } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageShell from '@/components/app/PageShell.vue';
import DocumentFormDialog from '@/components/documents/DocumentFormDialog.vue';
import DocumentRow from '@/components/documents/DocumentRow.vue';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';
import { index } from '@/routes/documents';
import type { PersonalDocument } from '@/types';

const props = defineProps<{
    today: string;
    documents: PersonalDocument[];
    types: string[];
    defaultReminderDays: number;
    maxFileKb: number;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Documents', href: index() }] },
});

const { t } = useI18n();

const open = ref(false);
const active = ref<PersonalDocument | null>(null);

function openDocument(document: PersonalDocument | null = null) {
    active.value = document;
    open.value = true;
}

const needsAttention = computed(() =>
    props.documents.filter((document) =>
        ['expired', 'expiring'].includes(document.status),
    ),
);

const others = computed(() =>
    props.documents.filter(
        (document) => !['expired', 'expiring'].includes(document.status),
    ),
);
</script>

<template>
    <PageShell
        :title="t('Documents')"
        :description="
            t('IDs, insurance and renewals, with a nudge before they expire.')
        "
    >
        <template #actions>
            <Button @click="openDocument()">
                <FilePlus />
                {{ t('New document') }}
            </Button>
        </template>

        <div v-if="documents.length" class="space-y-6">
            <section v-if="needsAttention.length">
                <h2 class="mb-2 text-sm font-semibold text-muted-foreground">
                    {{ t('Needs attention') }}
                </h2>
                <div class="rounded-2xl border bg-card p-1.5 shadow-xs">
                    <DocumentRow
                        v-for="document in needsAttention"
                        :key="document.id"
                        :document="document"
                        @edit="openDocument"
                    />
                </div>
            </section>

            <section v-if="others.length">
                <h2
                    v-if="needsAttention.length"
                    class="mb-2 text-sm font-semibold text-muted-foreground"
                >
                    {{ t('Everything else') }}
                </h2>
                <div class="rounded-2xl border bg-card p-1.5 shadow-xs">
                    <DocumentRow
                        v-for="document in others"
                        :key="document.id"
                        :document="document"
                        @edit="openDocument"
                    />
                </div>
            </section>
        </div>

        <EmptyState
            v-else
            :icon="FileText"
            :title="t('No documents yet')"
            :description="
                t(
                    'Add your passport, ID or insurance to get reminded before they expire.',
                )
            "
        >
            <Button variant="outline" @click="openDocument()">
                <FilePlus />
                {{ t('New document') }}
            </Button>
        </EmptyState>

        <DocumentFormDialog
            v-model:open="open"
            :document="active"
            :types="types"
            :default-reminder-days="defaultReminderDays"
            :max-file-kb="maxFileKb"
        />
    </PageShell>
</template>
