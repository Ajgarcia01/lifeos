<script setup lang="ts">
import { Eye, EyeOff, Paperclip } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { Badge } from '@/components/ui/badge';
import { useFormat } from '@/composables/useFormat';
import { useI18n } from '@/composables/useI18n';
import { documentTypes } from '@/lib/documents';
import type { PersonalDocument } from '@/types';

const props = defineProps<{ document: PersonalDocument }>();
const emit = defineEmits<{ edit: [document: PersonalDocument] }>();

const { t } = useI18n();
const { date } = useFormat();

// The full identifier is fetched only when the user asks to see it.
const revealed = ref<string | null>(null);
const revealing = ref(false);

async function toggleIdentifier() {
    if (revealed.value !== null) {
        revealed.value = null;

        return;
    }

    if (!props.document.identifier_url || revealing.value) {
        return;
    }

    revealing.value = true;

    try {
        const response = await fetch(props.document.identifier_url, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });

        if (response.ok) {
            revealed.value = (await response.json()).identifier ?? null;
        }
    } finally {
        revealing.value = false;
    }
}

watch(
    () => props.document.identifier_masked,
    () => (revealed.value = null),
);

const statusBadge = computed(() => {
    const days = props.document.days_until_expiry;

    switch (props.document.status) {
        case 'expired':
            return {
                label: t('Expired'),
                class: 'bg-rose-100 text-rose-800 dark:bg-rose-500/20 dark:text-rose-100',
            };
        case 'expiring':
            return {
                label:
                    days === 0
                        ? t('Expires today')
                        : t('In :count days', { count: days ?? 0 }),
                class: 'bg-amber-100 text-amber-900 dark:bg-amber-500/20 dark:text-amber-100',
            };
        case 'valid':
            return {
                label: t('Valid'),
                class: 'bg-emerald-50 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-100',
            };
        default:
            return null;
    }
});
</script>

<template>
    <div
        class="flex items-start gap-3 rounded-xl px-2 py-3 transition-colors hover:bg-muted/60"
    >
        <span
            class="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary"
        >
            <component
                :is="documentTypes[document.type]?.icon"
                class="size-4"
                aria-hidden="true"
            />
        </span>

        <button
            type="button"
            class="min-w-0 flex-1 rounded-md text-left focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            @click="emit('edit', document)"
        >
            <span class="flex flex-wrap items-center gap-2">
                <span class="text-sm font-medium">{{ document.name }}</span>
                <Badge
                    v-if="statusBadge"
                    variant="outline"
                    class="border-transparent"
                    :class="statusBadge.class"
                >
                    {{ statusBadge.label }}
                </Badge>
            </span>
            <span
                class="mt-0.5 flex flex-wrap gap-x-3 text-xs text-muted-foreground"
            >
                <span>{{
                    t(documentTypes[document.type]?.label ?? document.type)
                }}</span>
                <span v-if="document.expires_on">
                    {{
                        t('Expires :date', { date: date(document.expires_on) })
                    }}
                </span>
                <span v-else>{{ t('No expiry date') }}</span>
            </span>
        </button>

        <div class="flex shrink-0 items-center gap-1">
            <button
                v-if="document.identifier_masked"
                type="button"
                class="inline-flex items-center gap-1 rounded-md px-2 py-1 font-mono text-xs text-muted-foreground hover:bg-muted"
                :aria-label="
                    revealed !== null
                        ? t('Hide identifier')
                        : t('Show identifier')
                "
                :aria-busy="revealing"
                @click="toggleIdentifier"
            >
                {{ revealed ?? document.identifier_masked }}
                <EyeOff v-if="revealed !== null" class="size-3.5" />
                <Eye v-else class="size-3.5" />
            </button>
            <a
                v-if="document.file"
                :href="document.file.url"
                target="_blank"
                rel="noopener"
                class="rounded-md p-1.5 text-muted-foreground hover:bg-muted hover:text-foreground"
                :aria-label="t('Open :name', { name: document.file.name })"
            >
                <Paperclip class="size-4" />
            </a>
        </div>
    </div>
</template>
