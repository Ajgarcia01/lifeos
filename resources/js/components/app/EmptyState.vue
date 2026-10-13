<script setup lang="ts">
import type { Component } from 'vue';

defineProps<{
    icon?: Component;
    title: string;
    description?: string;
    compact?: boolean;
}>();
</script>

<template>
    <div
        class="flex flex-col items-center justify-center rounded-2xl border border-dashed text-center"
        :class="compact ? 'gap-2 px-4 py-6' : 'gap-3 px-6 py-12'"
    >
        <div
            v-if="icon"
            class="flex items-center justify-center rounded-full bg-primary/10 text-primary"
            :class="compact ? 'size-9' : 'size-12'"
        >
            <component :is="icon" :class="compact ? 'size-4' : 'size-5'" />
        </div>
        <div class="space-y-1">
            <p class="font-medium" :class="compact ? 'text-sm' : ''">
                {{ title }}
            </p>
            <p
                v-if="description"
                class="mx-auto max-w-sm text-sm text-muted-foreground"
            >
                {{ description }}
            </p>
        </div>
        <div v-if="$slots.default" class="mt-1">
            <slot />
        </div>
    </div>
</template>
