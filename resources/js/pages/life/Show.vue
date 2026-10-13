<script setup lang="ts">
import {
    Cake,
    CalendarCheck,
    CheckSquare,
    Mail,
    Pencil,
    Phone,
    Plus,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import PageShell from '@/components/app/PageShell.vue';
import SectionCard from '@/components/app/SectionCard.vue';
import PersonFormDialog from '@/components/life/PersonFormDialog.vue';
import TaskFormDialog from '@/components/tasks/TaskFormDialog.vue';
import TaskRow from '@/components/tasks/TaskRow.vue';
import { Button } from '@/components/ui/button';
import { useFormat } from '@/composables/useFormat';
import { useI18n } from '@/composables/useI18n';
import { index } from '@/routes/people';
import type { Person, TaskItem, TaskOptions } from '@/types';

const props = defineProps<{
    today: string;
    person: Person;
    tasks: TaskItem[];
    taskOptions: TaskOptions;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Life', href: index() }] },
});

const { t } = useI18n();
const { friendlyDate, relativeDay, intlLocale } = useFormat();

const birthdayLabel = computed(() => {
    const { birthday_month, birthday_day, birth_year } = props.person;

    if (!birthday_month || !birthday_day) {
        return null;
    }

    return new Intl.DateTimeFormat(intlLocale.value, {
        day: 'numeric',
        month: 'long',
        ...(birth_year ? { year: 'numeric' } : {}),
        timeZone: 'UTC',
    }).format(
        new Date(
            Date.UTC(birth_year ?? 2000, birthday_month - 1, birthday_day),
        ),
    );
});

const personOpen = ref(false);
const taskOpen = ref(false);
const activeTask = ref<TaskItem | null>(null);

function openTask(task: TaskItem | null = null) {
    activeTask.value = task;
    taskOpen.value = true;
}
</script>

<template>
    <PageShell :title="person.name" :head-title="person.name">
        <template #eyebrow>
            <p v-if="person.relationship" class="text-sm text-muted-foreground">
                {{ person.relationship }}
            </p>
        </template>

        <template #actions>
            <Button variant="outline" @click="personOpen = true">
                <Pencil />
                {{ t('Edit') }}
            </Button>
        </template>

        <div class="grid gap-5 lg:grid-cols-2">
            <SectionCard :title="t('About')">
                <dl class="space-y-3 text-sm">
                    <div v-if="birthdayLabel" class="flex gap-3">
                        <Cake class="mt-0.5 size-4 shrink-0 text-primary" />
                        <div>
                            <dt class="sr-only">{{ t('Birthday') }}</dt>
                            <dd>{{ birthdayLabel }}</dd>
                            <dd
                                v-if="person.next_birthday"
                                class="text-xs text-muted-foreground"
                            >
                                {{ relativeDay(person.next_birthday, today) }}
                                <template v-if="person.turning">
                                    ·
                                    {{
                                        t('turns :age', { age: person.turning })
                                    }}
                                </template>
                            </dd>
                        </div>
                    </div>
                    <div v-if="person.phone" class="flex gap-3">
                        <Phone
                            class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                        />
                        <dt class="sr-only">{{ t('Phone') }}</dt>
                        <dd>
                            <a
                                :href="`tel:${person.phone}`"
                                class="underline-offset-4 hover:underline"
                            >
                                {{ person.phone }}
                            </a>
                        </dd>
                    </div>
                    <div v-if="person.email" class="flex gap-3">
                        <Mail
                            class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                        />
                        <dt class="sr-only">{{ t('Email') }}</dt>
                        <dd class="min-w-0 truncate">
                            <a
                                :href="`mailto:${person.email}`"
                                class="underline-offset-4 hover:underline"
                            >
                                {{ person.email }}
                            </a>
                        </dd>
                    </div>
                    <div v-if="person.last_seen_on" class="flex gap-3">
                        <CalendarCheck
                            class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                        />
                        <dt class="sr-only">{{ t('Last seen') }}</dt>
                        <dd>
                            {{
                                t('Last seen :date', {
                                    date: friendlyDate(person.last_seen_on, {
                                        day: 'numeric',
                                        month: 'long',
                                        year: 'numeric',
                                    }),
                                })
                            }}
                        </dd>
                    </div>
                </dl>

                <p
                    v-if="person.notes"
                    class="mt-4 rounded-xl bg-muted/50 p-3 text-sm whitespace-pre-line"
                >
                    {{ person.notes }}
                </p>
                <p
                    v-else-if="
                        !birthdayLabel &&
                        !person.phone &&
                        !person.email &&
                        !person.last_seen_on
                    "
                    class="text-sm text-muted-foreground"
                >
                    {{ t('Add a birthday or a few notes to remember.') }}
                </p>
            </SectionCard>

            <SectionCard
                :title="t('To do')"
                :icon="CheckSquare"
                class="self-start"
            >
                <template #action>
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="t('New task')"
                        @click="openTask()"
                    >
                        <Plus />
                    </Button>
                </template>
                <div v-if="tasks.length" class="-mx-2">
                    <TaskRow
                        v-for="task in tasks"
                        :key="task.id"
                        :task="task"
                        :today="today"
                        @edit="openTask"
                    />
                </div>
                <p v-else class="text-sm text-muted-foreground">
                    {{ t('Call, gift, plan something together…') }}
                </p>
            </SectionCard>
        </div>

        <PersonFormDialog
            v-model:open="personOpen"
            :person="person"
            :today="today"
        />
        <TaskFormDialog
            v-model:open="taskOpen"
            :task="activeTask"
            :options="taskOptions"
            :defaults="{
                related_type: 'person',
                related_id: person.id,
                category: 'social',
            }"
        />
    </PageShell>
</template>
