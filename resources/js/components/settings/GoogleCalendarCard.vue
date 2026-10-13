<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { CalendarCheck, RefreshCw, Unplug } from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useFormat } from '@/composables/useFormat';
import { useI18n } from '@/composables/useI18n';
import { destroy, redirect, sync } from '@/routes/google';

export type GoogleIntegration = {
    configured: boolean;
    account: {
        email: string;
        calendar_id: string;
        last_synced_at: string | null;
        last_sync_status: 'success' | 'failed' | 'reconnect' | null;
        last_sync_error: string | null;
        events_count: number;
    } | null;
};

const props = defineProps<{ integration: GoogleIntegration }>();

const { t } = useI18n();
const { dateTime } = useFormat();

const syncing = ref(false);
const confirmingDisconnect = ref(false);
const disconnecting = ref(false);

const account = computed(() => props.integration.account);

const hasProblem = computed(
    () =>
        !!account.value?.last_sync_status &&
        account.value.last_sync_status !== 'success',
);

const status = computed(() => {
    if (!props.integration.configured) {
        return {
            label: t('Not available'),
            class: 'bg-muted text-muted-foreground',
        };
    }

    if (!account.value) {
        return {
            label: t('Not connected'),
            class: 'bg-muted text-muted-foreground',
        };
    }

    if (hasProblem.value) {
        return {
            label: t('Needs attention'),
            class: 'bg-amber-100 text-amber-900 dark:bg-amber-500/20 dark:text-amber-100',
        };
    }

    return {
        label: t('Connected'),
        class: 'bg-emerald-50 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-100',
    };
});

function syncNow() {
    syncing.value = true;
    router.post(
        sync.url(),
        {},
        {
            preserveScroll: true,
            onFinish: () => (syncing.value = false),
        },
    );
}

function disconnect() {
    disconnecting.value = true;
    router.delete(destroy.url(), {
        preserveScroll: true,
        onFinish: () => {
            disconnecting.value = false;
            confirmingDisconnect.value = false;
        },
    });
}
</script>

<template>
    <article class="space-y-4 rounded-2xl border bg-card p-4 shadow-xs sm:p-5">
        <header class="flex items-start gap-3">
            <span
                class="flex size-10 shrink-0 items-center justify-center rounded-xl border bg-background"
                aria-hidden="true"
            >
                <!-- Google "G" mark -->
                <svg viewBox="0 0 48 48" class="size-5">
                    <path
                        fill="#FFC107"
                        d="M43.6 20.1H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.6-.4-3.9z"
                    />
                    <path
                        fill="#FF3D00"
                        d="m6.3 14.7 6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"
                    />
                    <path
                        fill="#4CAF50"
                        d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z"
                    />
                    <path
                        fill="#1976D2"
                        d="M43.6 20.1H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.6-.4-3.9z"
                    />
                </svg>
            </span>
            <div class="min-w-0 flex-1 space-y-0.5">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="font-medium">Google Calendar</h3>
                    <Badge
                        variant="outline"
                        class="border-transparent"
                        :class="status.class"
                    >
                        {{ status.label }}
                    </Badge>
                </div>
                <p class="text-sm text-muted-foreground">
                    {{
                        t(
                            'See your Google events next to your own. Life OS only reads your calendar; it never changes it.',
                        )
                    }}
                </p>
            </div>
        </header>

        <p
            v-if="!integration.configured"
            class="rounded-xl border border-dashed p-3 text-sm text-muted-foreground"
        >
            {{ t('This integration is not available yet.') }}
        </p>

        <template v-else-if="!account">
            <p class="text-sm text-muted-foreground">
                {{
                    t(
                        'Connect your account to sync upcoming events every hour. You can disconnect at any time.',
                    )
                }}
            </p>
            <Button as="a" :href="redirect.url()">
                <CalendarCheck />
                {{ t('Connect Google Calendar') }}
            </Button>
        </template>

        <template v-else>
            <div class="space-y-0.5 rounded-xl bg-muted/50 p-3 text-sm">
                <p class="font-medium break-all">
                    {{ t('Connected as :email', { email: account.email }) }}
                </p>
                <p class="text-muted-foreground">
                    <template v-if="account.last_synced_at">
                        {{
                            t('Last synchronized :date', {
                                date: dateTime(account.last_synced_at),
                            })
                        }}
                        ·
                        {{
                            t(':count events', { count: account.events_count })
                        }}
                    </template>
                    <template v-else>
                        {{ t('Not synchronized yet') }}
                    </template>
                </p>
                <p
                    v-if="hasProblem && account.last_sync_error"
                    class="text-amber-700 dark:text-amber-300"
                    role="status"
                >
                    {{ t(account.last_sync_error) }}
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <Button
                    v-if="account.last_sync_status === 'reconnect'"
                    as="a"
                    :href="redirect.url()"
                >
                    <CalendarCheck />
                    {{ t('Reconnect') }}
                </Button>
                <Button
                    v-else
                    variant="outline"
                    :disabled="syncing"
                    @click="syncNow"
                >
                    <Spinner v-if="syncing" />
                    <RefreshCw v-else />
                    {{ t('Sync now') }}
                </Button>
                <Button
                    variant="ghost"
                    class="text-destructive hover:text-destructive"
                    @click="confirmingDisconnect = true"
                >
                    <Unplug />
                    {{ t('Disconnect') }}
                </Button>
            </div>
        </template>

        <ConfirmDialog
            v-model:open="confirmingDisconnect"
            :title="t('Disconnect Google Calendar?')"
            :description="
                t(
                    'Synchronized Google events will be removed from Life OS. Your own events stay. Nothing is deleted in Google.',
                )
            "
            :confirm-label="t('Disconnect')"
            :processing="disconnecting"
            @confirm="disconnect"
        />
    </article>
</template>
