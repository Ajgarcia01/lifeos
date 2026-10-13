<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { CalendarDays, ExternalLink, MapPin, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import FormField from '@/components/app/FormField.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { useFormat } from '@/composables/useFormat';
import { useI18n } from '@/composables/useI18n';
import { categoryStyle } from '@/lib/categories';
import { destroy, store, update } from '@/routes/events';
import type { EventItem } from '@/types';

const props = defineProps<{
    event?: EventItem | null;
    categories: string[];
    /** Day preselected when creating an event. */
    defaultDate?: string | null;
}>();

const open = defineModel<boolean>('open', { default: false });

const { t } = useI18n();
const { longDate, time } = useFormat();

type EventFormData = {
    title: string;
    description: string | null;
    location: string | null;
    category: string;
    all_day: boolean;
    start_date: string;
    start_time: string | null;
    end_date: string | null;
    end_time: string | null;
};

function initialData(): EventFormData {
    const event = props.event;

    if (event) {
        return {
            title: event.title,
            description: event.description,
            location: event.location,
            category: event.category,
            all_day: event.all_day,
            ...event.form,
            end_date:
                event.form.end_date === event.form.start_date
                    ? null
                    : event.form.end_date,
        };
    }

    return {
        title: '',
        description: null,
        location: null,
        category: 'personal',
        all_day: false,
        start_date: props.defaultDate ?? new Date().toISOString().slice(0, 10),
        start_time: '10:00',
        end_date: null,
        end_time: '11:00',
    };
}

const form = useForm<EventFormData>(initialData());
const confirmingDelete = ref(false);
const deleting = ref(false);

watch(open, (isOpen) => {
    if (isOpen) {
        form.defaults(initialData());
        form.reset();
        form.clearErrors();
    }
});

const readOnly = computed(() => Boolean(props.event && !props.event.editable));
const isEditing = computed(() => Boolean(props.event));

const categoryOptions = computed(() =>
    props.categories.map((value) => ({
        value,
        label: t(categoryStyle(value).label),
    })),
);

const readOnlyWhen = computed(() => {
    const event = props.event;

    if (!event) {
        return '';
    }

    const days =
        event.start_date === event.end_date
            ? longDate(event.start_date)
            : `${longDate(event.start_date)} – ${longDate(event.end_date)}`;

    if (event.all_day) {
        return days;
    }

    return `${days} · ${time(event.starts_at)}${event.ends_at ? ` – ${time(event.ends_at)}` : ''}`;
});

function submit() {
    const options = {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    };

    form.transform((data) => ({
        ...data,
        start_time: data.all_day ? null : data.start_time,
        end_time: data.all_day ? null : data.end_time,
    }));

    if (props.event) {
        form.submit(update(props.event.id), options);
    } else {
        form.submit(store(), options);
    }
}

function confirmDelete() {
    if (!props.event) {
        return;
    }

    deleting.value = true;
    router.delete(destroy.url(props.event.id), {
        preserveScroll: true,
        onSuccess: () => {
            confirmingDelete.value = false;
            open.value = false;
        },
        onFinish: () => (deleting.value = false),
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-lg">
            <!-- Read-only Google Calendar event -->
            <template v-if="readOnly && event">
                <DialogHeader>
                    <DialogTitle>{{ event.title }}</DialogTitle>
                    <DialogDescription>
                        {{ t('Synced from Google Calendar · read-only') }}
                    </DialogDescription>
                </DialogHeader>
                <dl class="grid gap-3 text-sm">
                    <div class="flex gap-3">
                        <CalendarDays
                            class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                        />
                        <dd>{{ readOnlyWhen }}</dd>
                    </div>
                    <div v-if="event.location" class="flex gap-3">
                        <MapPin
                            class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                        />
                        <dd>{{ event.location }}</dd>
                    </div>
                    <p
                        v-if="event.description"
                        class="whitespace-pre-line text-muted-foreground"
                    >
                        {{ event.description }}
                    </p>
                </dl>
                <DialogFooter>
                    <Button v-if="event.html_link" variant="outline" as-child>
                        <a
                            :href="event.html_link"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <ExternalLink />
                            {{ t('Open in Google Calendar') }}
                        </a>
                    </Button>
                </DialogFooter>
            </template>

            <template v-else>
                <DialogHeader>
                    <DialogTitle>
                        {{ isEditing ? t('Edit event') : t('New event') }}
                    </DialogTitle>
                </DialogHeader>

                <form class="grid gap-4" @submit.prevent="submit">
                    <FormField
                        :label="t('Title')"
                        for="event-title"
                        :error="form.errors.title"
                    >
                        <Input
                            id="event-title"
                            v-model="form.title"
                            required
                            maxlength="255"
                            autocomplete="off"
                        />
                    </FormField>

                    <Label for="event-all-day" class="font-normal">
                        <Checkbox id="event-all-day" v-model="form.all_day" />
                        {{ t('All day') }}
                    </Label>

                    <div class="grid grid-cols-2 gap-3">
                        <FormField
                            :label="t('Starts')"
                            for="event-start-date"
                            :error="form.errors.start_date"
                        >
                            <Input
                                id="event-start-date"
                                v-model="form.start_date"
                                type="date"
                                required
                            />
                        </FormField>
                        <FormField
                            v-if="!form.all_day"
                            :label="t('Time')"
                            for="event-start-time"
                            :error="form.errors.start_time"
                        >
                            <Input
                                id="event-start-time"
                                v-model="form.start_time"
                                type="time"
                                required
                            />
                        </FormField>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <FormField
                            :label="t('Ends')"
                            for="event-end-date"
                            :error="form.errors.end_date"
                            :hint="t('Leave empty for the same day')"
                            optional
                        >
                            <Input
                                id="event-end-date"
                                v-model="form.end_date"
                                type="date"
                                :min="form.start_date"
                            />
                        </FormField>
                        <FormField
                            v-if="!form.all_day"
                            :label="t('Time')"
                            for="event-end-time"
                            :error="form.errors.end_time"
                            optional
                        >
                            <Input
                                id="event-end-time"
                                v-model="form.end_time"
                                type="time"
                            />
                        </FormField>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <FormField
                            :label="t('Category')"
                            for="event-category"
                            :error="form.errors.category"
                        >
                            <NativeSelect
                                id="event-category"
                                v-model="form.category"
                                :options="categoryOptions"
                            />
                        </FormField>
                        <FormField
                            :label="t('Location')"
                            for="event-location"
                            :error="form.errors.location"
                            optional
                        >
                            <Input
                                id="event-location"
                                v-model="form.location"
                                maxlength="255"
                            />
                        </FormField>
                    </div>

                    <FormField
                        :label="t('Notes')"
                        for="event-description"
                        :error="form.errors.description"
                        optional
                    >
                        <Textarea
                            id="event-description"
                            v-model="form.description"
                            rows="3"
                        />
                    </FormField>

                    <DialogFooter class="mt-2 gap-2 sm:justify-between">
                        <Button
                            v-if="isEditing"
                            type="button"
                            variant="ghost"
                            class="text-destructive hover:text-destructive"
                            @click="confirmingDelete = true"
                        >
                            <Trash2 />
                            {{ t('Delete') }}
                        </Button>
                        <span v-else />
                        <div class="flex gap-2">
                            <Button
                                type="button"
                                variant="secondary"
                                @click="open = false"
                            >
                                {{ t('Cancel') }}
                            </Button>
                            <Button type="submit" :disabled="form.processing">
                                <Spinner v-if="form.processing" />
                                {{ isEditing ? t('Save') : t('Add event') }}
                            </Button>
                        </div>
                    </DialogFooter>
                </form>
            </template>
        </DialogContent>
    </Dialog>

    <ConfirmDialog
        v-model:open="confirmingDelete"
        :title="t('Delete this event?')"
        :description="t('This cannot be undone.')"
        :processing="deleting"
        @confirm="confirmDelete"
    />
</template>
