<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Cake,
    CheckSquare,
    FileWarning,
    Info,
    Plane,
    Target,
} from '@lucide/vue';
import type { Component } from 'vue';
import type { TodayAlert } from '@/types';

defineProps<{ alerts: TodayAlert[] }>();

const icons: Record<string, Component> = {
    task: CheckSquare,
    document: FileWarning,
    birthday: Cake,
    trip: Plane,
    goal: Target,
};

const tone: Record<string, string> = {
    danger: 'bg-rose-50 text-rose-900 dark:bg-rose-500/10 dark:text-rose-100',
    warning:
        'bg-amber-50 text-amber-900 dark:bg-amber-500/10 dark:text-amber-100',
    info: 'bg-muted/60 text-foreground',
};

const iconTone: Record<string, string> = {
    danger: 'text-rose-600 dark:text-rose-300',
    warning: 'text-amber-600 dark:text-amber-300',
    info: 'text-primary',
};

function iconFor(alert: TodayAlert): Component {
    return (
        icons[alert.type] ?? (alert.severity === 'info' ? Info : AlertTriangle)
    );
}
</script>

<template>
    <ul class="space-y-2">
        <li v-for="(alert, index) in alerts" :key="index">
            <component
                :is="alert.href ? Link : 'div'"
                :href="alert.href ?? undefined"
                class="flex items-start gap-3 rounded-xl px-3 py-2.5 text-sm transition-opacity"
                :class="[
                    tone[alert.severity],
                    { 'hover:opacity-80': alert.href },
                ]"
            >
                <component
                    :is="iconFor(alert)"
                    class="mt-0.5 size-4 shrink-0"
                    :class="iconTone[alert.severity]"
                    aria-hidden="true"
                />
                <span class="min-w-0">
                    <span class="block font-medium">{{ alert.title }}</span>
                    <span
                        v-if="alert.description"
                        class="block text-xs opacity-80"
                    >
                        {{ alert.description }}
                    </span>
                </span>
            </component>
        </li>
    </ul>
</template>
