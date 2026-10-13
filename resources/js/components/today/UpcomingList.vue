<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Cake, CalendarDays, FileText, Plane, Target } from '@lucide/vue';
import type { Component } from 'vue';
import { useFormat } from '@/composables/useFormat';
import type { UpcomingItem } from '@/types';

defineProps<{
    items: UpcomingItem[];
    today: string;
}>();

const { relativeDay } = useFormat();

const icons: Record<string, Component> = {
    event: CalendarDays,
    trip: Plane,
    birthday: Cake,
    document: FileText,
    goal: Target,
};
</script>

<template>
    <ul class="-mx-2">
        <li v-for="(item, index) in items" :key="index">
            <component
                :is="item.href ? Link : 'div'"
                :href="item.href ?? undefined"
                class="flex items-center gap-3 rounded-xl px-2 py-2 transition-colors"
                :class="{ 'hover:bg-muted/60': item.href }"
            >
                <span
                    class="flex size-8 shrink-0 items-center justify-center rounded-full bg-muted text-muted-foreground"
                >
                    <component
                        :is="icons[item.type] ?? CalendarDays"
                        class="size-4"
                    />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-medium">
                        {{ item.title }}
                    </span>
                    <span class="block text-xs text-muted-foreground">
                        {{ relativeDay(item.date, today) }}
                        <template v-if="item.time"> · {{ item.time }}</template>
                    </span>
                </span>
            </component>
        </li>
    </ul>
</template>
