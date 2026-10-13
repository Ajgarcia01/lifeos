<script setup lang="ts">
import { Cake, Search, UserPlus, Users } from '@lucide/vue';
import { computed, ref } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageShell from '@/components/app/PageShell.vue';
import SectionCard from '@/components/app/SectionCard.vue';
import PersonCard from '@/components/life/PersonCard.vue';
import PersonFormDialog from '@/components/life/PersonFormDialog.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useFormat } from '@/composables/useFormat';
import { useI18n } from '@/composables/useI18n';
import { index } from '@/routes/people';
import type { Person } from '@/types';

const props = defineProps<{
    today: string;
    people: Person[];
    upcomingBirthdays: Person[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Life', href: index() }] },
});

const { t } = useI18n();
const { relativeDay } = useFormat();

const open = ref(false);
const search = ref('');

const filtered = computed(() => {
    const term = search.value.trim().toLocaleLowerCase();

    if (!term) {
        return props.people;
    }

    return props.people.filter((person) =>
        [person.name, person.relationship ?? '']
            .join(' ')
            .toLocaleLowerCase()
            .includes(term),
    );
});
</script>

<template>
    <PageShell
        :title="t('Life')"
        :description="
            t('The people who matter and what to remember about them.')
        "
        width="wide"
    >
        <template #actions>
            <Button @click="open = true">
                <UserPlus />
                {{ t('Add someone') }}
            </Button>
        </template>

        <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
            <section class="space-y-4">
                <label v-if="people.length > 6" class="relative block">
                    <span class="sr-only">{{ t('Search people') }}</span>
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        v-model="search"
                        type="search"
                        class="pl-9"
                        :placeholder="t('Search people')"
                    />
                </label>

                <div v-if="filtered.length" class="grid gap-3 sm:grid-cols-2">
                    <PersonCard
                        v-for="person in filtered"
                        :key="person.id"
                        :person="person"
                        :today="today"
                    />
                </div>
                <EmptyState
                    v-else-if="!people.length"
                    :icon="Users"
                    :title="t('Nobody here yet')"
                    :description="
                        t(
                            'Add family and friends to remember birthdays and the little things.',
                        )
                    "
                >
                    <Button variant="outline" @click="open = true">
                        <UserPlus />
                        {{ t('Add someone') }}
                    </Button>
                </EmptyState>
                <p v-else class="text-sm text-muted-foreground">
                    {{ t('No one matches your search.') }}
                </p>
            </section>

            <SectionCard
                v-if="upcomingBirthdays.length"
                :title="t('Next birthdays')"
                :icon="Cake"
                class="self-start"
            >
                <ul class="space-y-2">
                    <li
                        v-for="person in upcomingBirthdays"
                        :key="person.id"
                        class="flex items-center justify-between gap-3 text-sm"
                    >
                        <span class="truncate">{{ person.name }}</span>
                        <span class="shrink-0 text-xs text-muted-foreground">
                            {{ relativeDay(person.next_birthday!, today) }}
                            <template v-if="person.turning">
                                · {{ t('turns :age', { age: person.turning }) }}
                            </template>
                        </span>
                    </li>
                </ul>
            </SectionCard>
        </div>

        <PersonFormDialog v-model:open="open" :today="today" />
    </PageShell>
</template>
