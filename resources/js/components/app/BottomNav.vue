<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Menu } from '@lucide/vue';
import { computed } from 'vue';
import { useSidebar } from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { useI18n } from '@/composables/useI18n';
import { primaryNavigation } from '@/lib/navigation';

const { isCurrentOrParentUrl } = useCurrentUrl();
const { t } = useI18n();
const { setOpenMobile } = useSidebar();

const items = computed(() =>
    primaryNavigation.filter((item) => item.mobile).slice(0, 4),
);
</script>

<template>
    <nav
        class="fixed inset-x-0 bottom-0 z-40 border-t bg-background/90 pb-[env(safe-area-inset-bottom)] backdrop-blur md:hidden"
        :aria-label="t('Main navigation')"
    >
        <ul class="mx-auto flex max-w-md items-stretch justify-around">
            <li v-for="item in items" :key="item.title" class="flex-1">
                <Link
                    :href="item.href"
                    class="flex flex-col items-center gap-1 px-2 py-2.5 text-[11px] font-medium text-muted-foreground transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    :class="{
                        'text-primary': isCurrentOrParentUrl(item.href),
                    }"
                    :aria-current="
                        isCurrentOrParentUrl(item.href) ? 'page' : undefined
                    "
                >
                    <component :is="item.icon" class="size-5" />
                    <span>{{ t(item.title) }}</span>
                </Link>
            </li>
            <li class="flex-1">
                <button
                    type="button"
                    class="flex w-full flex-col items-center gap-1 px-2 py-2.5 text-[11px] font-medium text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    @click="setOpenMobile(true)"
                >
                    <Menu class="size-5" />
                    <span>{{ t('More') }}</span>
                </button>
            </li>
        </ul>
    </nav>
</template>
