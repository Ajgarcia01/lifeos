<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import { NotebookPen, Plus, Search, X } from '@lucide/vue';
import { ref, watch } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageShell from '@/components/app/PageShell.vue';
import MemoryCard from '@/components/memory/MemoryCard.vue';
import MemoryFormDialog from '@/components/memory/MemoryFormDialog.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useI18n } from '@/composables/useI18n';
import { index } from '@/routes/memory';
import type { Memory } from '@/types';

const props = defineProps<{
    filters: { q: string; tag: string };
    memories: Memory[];
    pagination: { current_page: number; last_page: number; total: number };
    tags: { name: string; slug: string; count: number }[];
    categories: string[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Memory', href: index() }] },
});

const { t } = useI18n();

const search = ref(props.filters.q);
const open = ref(false);
const active = ref<Memory | null>(null);

function openMemory(memory: Memory | null = null) {
    active.value = memory;
    open.value = true;
}

function visit(query: Record<string, string | number>) {
    const clean = Object.fromEntries(
        Object.entries(query).filter(([, value]) => value !== ''),
    );

    router.get(
        index.url({ query: clean }),
        {},
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

const runSearch = useDebounceFn(
    (value: string) => visit({ q: value.trim(), tag: props.filters.tag }),
    300,
);

watch(search, (value) => runSearch(value));

function toggleTag(slug: string) {
    visit({
        q: search.value.trim(),
        tag: props.filters.tag === slug ? '' : slug,
    });
}
</script>

<template>
    <PageShell
        :title="t('Memory')"
        :description="t('Small things worth remembering later.')"
        width="wide"
    >
        <template #actions>
            <Button @click="openMemory()">
                <Plus />
                {{ t('Remember something') }}
            </Button>
        </template>

        <div class="mb-5 space-y-3">
            <label class="relative block">
                <span class="sr-only">{{ t('Search memories') }}</span>
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="search"
                    type="search"
                    class="pl-9"
                    :placeholder="t('Search memories')"
                />
            </label>

            <div
                v-if="tags.length"
                class="flex flex-wrap gap-2"
                :aria-label="t('Filter by tag')"
            >
                <button
                    v-for="tag in tags"
                    :key="tag.slug"
                    type="button"
                    class="inline-flex items-center gap-1 rounded-full border px-3 py-1 text-xs transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    :class="
                        filters.tag === tag.slug
                            ? 'border-primary bg-primary text-primary-foreground'
                            : 'bg-card text-muted-foreground hover:text-foreground'
                    "
                    :aria-pressed="filters.tag === tag.slug"
                    @click="toggleTag(tag.slug)"
                >
                    #{{ tag.name }}
                    <span class="opacity-70">{{ tag.count }}</span>
                    <X v-if="filters.tag === tag.slug" class="size-3" />
                </button>
            </div>
        </div>

        <div
            v-if="memories.length"
            class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3"
        >
            <MemoryCard
                v-for="memory in memories"
                :key="memory.id"
                :memory="memory"
                @edit="openMemory"
            />
        </div>

        <EmptyState
            v-else-if="filters.q || filters.tag"
            :icon="Search"
            :title="t('Nothing found')"
            :description="t('Try other words or remove the tag filter.')"
        />
        <EmptyState
            v-else
            :icon="NotebookPen"
            :title="t('Your memory is empty')"
            :description="
                t(
                    'Clothing sizes, a dish you loved, a hotel to avoid… save it here.',
                )
            "
        >
            <Button variant="outline" @click="openMemory()">
                <Plus />
                {{ t('Remember something') }}
            </Button>
        </EmptyState>

        <nav
            v-if="pagination.last_page > 1"
            class="mt-6 flex items-center justify-between"
            :aria-label="t('Pagination')"
        >
            <Button
                variant="outline"
                as-child
                :class="{
                    'pointer-events-none opacity-50':
                        pagination.current_page <= 1,
                }"
            >
                <Link
                    :href="
                        index({
                            query: {
                                ...filters,
                                page: pagination.current_page - 1,
                            },
                        })
                    "
                    preserve-scroll
                >
                    {{ t('Newer') }}
                </Link>
            </Button>
            <span class="text-sm text-muted-foreground">
                {{ pagination.current_page }} / {{ pagination.last_page }}
            </span>
            <Button
                variant="outline"
                as-child
                :class="{
                    'pointer-events-none opacity-50':
                        pagination.current_page >= pagination.last_page,
                }"
            >
                <Link
                    :href="
                        index({
                            query: {
                                ...filters,
                                page: pagination.current_page + 1,
                            },
                        })
                    "
                    preserve-scroll
                >
                    {{ t('Older') }}
                </Link>
            </Button>
        </nav>

        <MemoryFormDialog
            v-model:open="open"
            :memory="active"
            :categories="categories"
        />
    </PageShell>
</template>
