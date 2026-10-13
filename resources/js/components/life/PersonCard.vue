<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Cake } from '@lucide/vue';
import { computed } from 'vue';
import { useFormat } from '@/composables/useFormat';
import { useInitials } from '@/composables/useInitials';
import { show } from '@/routes/people';
import type { Person } from '@/types';

const props = defineProps<{
    person: Person;
    today: string;
}>();

const { relativeDay } = useFormat();
const { getInitials } = useInitials();

const birthday = computed(() =>
    props.person.next_birthday
        ? relativeDay(props.person.next_birthday, props.today)
        : null,
);
</script>

<template>
    <Link
        :href="show(person.id)"
        class="flex items-center gap-3 rounded-2xl border bg-card p-3 shadow-xs transition-colors hover:border-primary/40 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
    >
        <span
            class="flex size-11 shrink-0 items-center justify-center rounded-full bg-primary/10 text-sm font-semibold text-primary"
            aria-hidden="true"
        >
            {{ getInitials(person.name) }}
        </span>
        <span class="min-w-0 flex-1">
            <span class="block truncate font-medium">{{ person.name }}</span>
            <span class="flex items-center gap-2 text-xs text-muted-foreground">
                <span v-if="person.relationship" class="truncate">
                    {{ person.relationship }}
                </span>
                <span
                    v-if="birthday"
                    class="inline-flex shrink-0 items-center gap-1"
                >
                    <Cake class="size-3" />
                    {{ birthday }}
                </span>
            </span>
        </span>
    </Link>
</template>
