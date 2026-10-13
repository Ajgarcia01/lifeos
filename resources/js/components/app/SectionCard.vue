<script setup lang="ts">
import type { Component } from 'vue';

defineProps<{
    title?: string;
    description?: string;
    icon?: Component;
}>();
</script>

<template>
    <section class="rounded-2xl border bg-card p-4 shadow-xs md:p-5">
        <header
            v-if="title || $slots.action"
            class="mb-3 flex items-center justify-between gap-3"
        >
            <div class="flex min-w-0 items-center gap-2">
                <component
                    :is="icon"
                    v-if="icon"
                    class="size-4 shrink-0 text-muted-foreground"
                />
                <div class="min-w-0">
                    <h2 class="text-sm font-semibold tracking-tight">
                        {{ title }}
                    </h2>
                    <p v-if="description" class="text-xs text-muted-foreground">
                        {{ description }}
                    </p>
                </div>
            </div>
            <slot name="action" />
        </header>
        <slot />
    </section>
</template>
