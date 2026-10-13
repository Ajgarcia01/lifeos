/**
 * Visual treatment and English label keys for categories shared by events
 * and tasks. Class names are written out in full so Tailwind can see them.
 */
export type CategoryStyle = {
    label: string;
    dot: string;
    soft: string;
};

const styles: Record<string, CategoryStyle> = {
    social: {
        label: 'Social',
        dot: 'bg-rose-500',
        soft: 'bg-rose-50 text-rose-900 dark:bg-rose-500/15 dark:text-rose-100',
    },
    family: {
        label: 'Family',
        dot: 'bg-amber-500',
        soft: 'bg-amber-50 text-amber-900 dark:bg-amber-500/15 dark:text-amber-100',
    },
    sport: {
        label: 'Sport',
        dot: 'bg-emerald-500',
        soft: 'bg-emerald-50 text-emerald-900 dark:bg-emerald-500/15 dark:text-emerald-100',
    },
    health: {
        label: 'Health',
        dot: 'bg-teal-500',
        soft: 'bg-teal-50 text-teal-900 dark:bg-teal-500/15 dark:text-teal-100',
    },
    travel: {
        label: 'Travel',
        dot: 'bg-sky-500',
        soft: 'bg-sky-50 text-sky-900 dark:bg-sky-500/15 dark:text-sky-100',
    },
    leisure: {
        label: 'Leisure',
        dot: 'bg-violet-500',
        soft: 'bg-violet-50 text-violet-900 dark:bg-violet-500/15 dark:text-violet-100',
    },
    personal: {
        label: 'Personal',
        dot: 'bg-stone-500',
        soft: 'bg-stone-100 text-stone-900 dark:bg-stone-500/20 dark:text-stone-100',
    },
    appointment: {
        label: 'Appointment',
        dot: 'bg-indigo-500',
        soft: 'bg-indigo-50 text-indigo-900 dark:bg-indigo-500/15 dark:text-indigo-100',
    },
    home: {
        label: 'Home',
        dot: 'bg-orange-500',
        soft: 'bg-orange-50 text-orange-900 dark:bg-orange-500/15 dark:text-orange-100',
    },
    documents: {
        label: 'Documents',
        dot: 'bg-slate-500',
        soft: 'bg-slate-100 text-slate-900 dark:bg-slate-500/20 dark:text-slate-100',
    },
    other: {
        label: 'Other',
        dot: 'bg-zinc-400',
        soft: 'bg-zinc-100 text-zinc-900 dark:bg-zinc-500/20 dark:text-zinc-100',
    },
};

/** Read-only Google events share one neutral treatment. */
export const googleStyle: CategoryStyle = {
    label: 'Google Calendar',
    dot: 'bg-blue-500',
    soft: 'bg-blue-50 text-blue-900 ring-1 ring-blue-200 ring-inset dark:bg-blue-500/15 dark:text-blue-100 dark:ring-blue-500/30',
};

export function categoryStyle(category: string): CategoryStyle {
    return styles[category] ?? styles.other;
}

export const priorityLabels: Record<string, string> = {
    low: 'Low',
    normal: 'Normal',
    high: 'High',
};
