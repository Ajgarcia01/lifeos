<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useFormat } from '@/composables/useFormat';
import { index } from '@/routes/memory';
import type { Memory } from '@/types';

defineProps<{ memory: Memory }>();
const emit = defineEmits<{ edit: [memory: Memory] }>();

const { friendlyDate } = useFormat();
</script>

<template>
    <article
        class="flex flex-col gap-2 rounded-2xl border bg-card p-4 shadow-xs transition-colors hover:border-primary/40"
    >
        <button
            type="button"
            class="space-y-1 rounded-md text-left focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            @click="emit('edit', memory)"
        >
            <h3 v-if="memory.title" class="font-medium">{{ memory.title }}</h3>
            <p class="line-clamp-5 text-sm whitespace-pre-line">
                {{ memory.content }}
            </p>
        </button>
        <footer
            class="mt-auto flex flex-wrap items-center gap-2 pt-1 text-xs text-muted-foreground"
        >
            <span v-if="memory.category">{{ memory.category }}</span>
            <span v-if="memory.happened_on">
                {{
                    friendlyDate(memory.happened_on, {
                        day: 'numeric',
                        month: 'short',
                        year: 'numeric',
                    })
                }}
            </span>
            <Link
                v-for="tag in memory.tags"
                :key="tag.slug"
                :href="index({ query: { tag: tag.slug } })"
                class="rounded-full bg-muted px-2 py-0.5 hover:bg-primary/10 hover:text-primary"
            >
                #{{ tag.name }}
            </Link>
        </footer>
    </article>
</template>
