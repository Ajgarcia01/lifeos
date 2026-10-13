<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

withDefaults(
    defineProps<{
        title: string;
        description?: string;
        headTitle?: string;
        width?: 'narrow' | 'default' | 'wide';
    }>(),
    {
        width: 'default',
    },
);
</script>

<template>
    <Head :title="headTitle ?? title" />

    <div
        class="mx-auto w-full px-4 pt-6 pb-28 md:px-8 md:pt-8 md:pb-12"
        :class="{
            'max-w-2xl': width === 'narrow',
            'max-w-4xl': width === 'default',
            'max-w-6xl': width === 'wide',
        }"
    >
        <header
            class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between md:mb-8"
        >
            <div class="min-w-0 space-y-1">
                <slot name="eyebrow" />
                <h1 class="text-2xl font-semibold tracking-tight md:text-3xl">
                    {{ title }}
                </h1>
                <p v-if="description" class="text-muted-foreground">
                    {{ description }}
                </p>
            </div>
            <div
                v-if="$slots.actions"
                class="flex shrink-0 flex-wrap items-center gap-2"
            >
                <slot name="actions" />
            </div>
        </header>

        <slot />
    </div>
</template>
