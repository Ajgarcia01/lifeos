<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { LogOut, Settings, X } from '@lucide/vue';
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useSidebar } from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { useI18n } from '@/composables/useI18n';
import { useInitials } from '@/composables/useInitials';
import { primaryNavigation } from '@/lib/navigation';
import { logout } from '@/routes';
import { edit as editProfile } from '@/routes/profile';

/**
 * Full-screen navigation for phones. It shares the sidebar's mobile
 * open state, so the header trigger and the bottom bar both open it.
 */
const { openMobile, setOpenMobile } = useSidebar();
const { isCurrentOrParentUrl } = useCurrentUrl();
const { t } = useI18n();
const { getInitials } = useInitials();

const page = usePage();
const user = computed(() => page.props.auth.user);

const closeButton = ref<HTMLButtonElement | null>(null);

function close() {
    setOpenMobile(false);
}

function onKeydown(event: KeyboardEvent) {
    if (event.key === 'Escape') {
        close();
    }
}

watch(openMobile, async (open) => {
    // Keep the page behind still while the menu covers it.
    document.documentElement.style.overflow = open ? 'hidden' : '';

    if (open) {
        document.addEventListener('keydown', onKeydown);
        await nextTick();
        closeButton.value?.focus();
    } else {
        document.removeEventListener('keydown', onKeydown);
    }
});

onBeforeUnmount(() => {
    document.documentElement.style.overflow = '';
    document.removeEventListener('keydown', onKeydown);
});

function logOut() {
    close();
    router.flushAll();
}
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0 scale-[0.98]"
            leave-active-class="transition duration-150 ease-in"
            leave-to-class="opacity-0 scale-[0.98]"
        >
            <div
                v-if="openMobile"
                class="fixed inset-0 z-50 flex flex-col overflow-y-auto bg-background pt-[env(safe-area-inset-top)] pb-[env(safe-area-inset-bottom)] md:hidden"
                role="dialog"
                aria-modal="true"
                :aria-label="t('Menu')"
            >
                <div class="flex items-center justify-between px-5 py-4">
                    <AppLogoIcon class="size-7 text-primary" />
                    <button
                        ref="closeButton"
                        type="button"
                        class="flex size-10 items-center justify-center rounded-full bg-muted text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        :aria-label="t('Close menu')"
                        @click="close"
                    >
                        <X class="size-5" />
                    </button>
                </div>

                <div
                    class="mx-auto flex w-full max-w-sm flex-1 flex-col justify-center gap-8 px-6 pb-8"
                >
                    <div class="flex flex-col items-center gap-2 text-center">
                        <Avatar class="size-16 rounded-2xl text-lg">
                            <AvatarImage
                                v-if="user.avatar"
                                :src="user.avatar"
                                :alt="user.name"
                            />
                            <AvatarFallback
                                class="rounded-2xl bg-primary/10 font-semibold text-primary"
                            >
                                {{ getInitials(user.name) }}
                            </AvatarFallback>
                        </Avatar>
                        <div>
                            <p class="text-lg font-semibold">{{ user.name }}</p>
                            <p class="text-sm text-muted-foreground">
                                {{ user.email }}
                            </p>
                        </div>
                    </div>

                    <nav :aria-label="t('Main navigation')">
                        <ul class="grid grid-cols-2 gap-3">
                            <li
                                v-for="item in primaryNavigation"
                                :key="item.title"
                            >
                                <Link
                                    :href="item.href"
                                    class="flex flex-col items-center justify-center gap-2 rounded-2xl border bg-card px-3 py-4 text-sm font-medium shadow-xs transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.98]"
                                    :class="
                                        isCurrentOrParentUrl(item.href)
                                            ? 'border-primary/40 bg-primary/10 text-primary'
                                            : 'text-foreground'
                                    "
                                    :aria-current="
                                        isCurrentOrParentUrl(item.href)
                                            ? 'page'
                                            : undefined
                                    "
                                    @click="close"
                                >
                                    <span
                                        class="flex size-10 items-center justify-center rounded-full bg-primary/10 text-primary"
                                    >
                                        <component
                                            :is="item.icon"
                                            class="size-5"
                                        />
                                    </span>
                                    {{ t(item.title) }}
                                </Link>
                            </li>
                        </ul>
                    </nav>

                    <div class="grid grid-cols-2 gap-3">
                        <Link
                            :href="editProfile()"
                            class="flex items-center justify-center gap-2 rounded-xl border px-3 py-3 text-sm font-medium focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            :class="{
                                'border-primary/40 text-primary':
                                    isCurrentOrParentUrl('/settings'),
                            }"
                            @click="close"
                        >
                            <Settings class="size-4" />
                            {{ t('Settings') }}
                        </Link>
                        <Link
                            :href="logout()"
                            as="button"
                            class="flex items-center justify-center gap-2 rounded-xl border px-3 py-3 text-sm font-medium text-destructive focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            data-test="mobile-logout-button"
                            @click="logOut"
                        >
                            <LogOut class="size-4" />
                            {{ t('Log out') }}
                        </Link>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
