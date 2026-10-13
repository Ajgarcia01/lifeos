import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from '@/composables/useI18n';
import type { Preferences } from '@/types';

const fallbackPreferences: Preferences = {
    timezone: 'UTC',
    locale: 'en',
    date_format: 'd/m/Y',
    week_starts_on: 1,
    units: 'metric',
};

const KM_PER_MILE = 1.609344;

/**
 * Parse a plain `YYYY-MM-DD` date as a calendar date (no timezone shift).
 */
export function parseDateOnly(value: string): Date {
    const [year, month, day] = value.slice(0, 10).split('-').map(Number);

    return new Date(Date.UTC(year, month - 1, day, 12));
}

/**
 * Display helpers that honor the user's timezone, language, date format and units.
 */
export function useFormat() {
    const page = usePage();
    const { t } = useI18n();

    const preferences = computed<Preferences>(
        () => page.props.auth?.preferences ?? fallbackPreferences,
    );
    const intlLocale = computed(() =>
        preferences.value.locale === 'es' ? 'es-ES' : 'en-GB',
    );

    function datePartsInZone(date: Date, timeZone: string) {
        const parts = new Intl.DateTimeFormat('en-CA', {
            timeZone,
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
        }).formatToParts(date);
        const get = (type: string) =>
            parts.find((part) => part.type === type)?.value ?? '';

        return { year: get('year'), month: get('month'), day: get('day') };
    }

    function applyPattern(parts: {
        year: string;
        month: string;
        day: string;
    }): string {
        switch (preferences.value.date_format) {
            case 'm/d/Y':
                return `${parts.month}/${parts.day}/${parts.year}`;
            case 'Y-m-d':
                return `${parts.year}-${parts.month}-${parts.day}`;
            default:
                return `${parts.day}/${parts.month}/${parts.year}`;
        }
    }

    /** Numeric date using the preferred pattern, e.g. 09/10/2026. */
    function date(value: string | null | undefined): string {
        if (!value) {
            return '';
        }

        if (/^\d{4}-\d{2}-\d{2}$/.test(value)) {
            const [year, month, day] = value.split('-');

            return applyPattern({ year, month, day });
        }

        return applyPattern(
            datePartsInZone(new Date(value), preferences.value.timezone),
        );
    }

    /** Friendly date, e.g. "Fri, 9 Oct". Dates without time are not shifted. */
    function friendlyDate(
        value: string | null | undefined,
        options: Intl.DateTimeFormatOptions = {
            weekday: 'short',
            day: 'numeric',
            month: 'short',
        },
    ): string {
        if (!value) {
            return '';
        }

        const dateOnly = /^\d{4}-\d{2}-\d{2}$/.test(value);

        return new Intl.DateTimeFormat(intlLocale.value, {
            ...options,
            timeZone: dateOnly ? 'UTC' : preferences.value.timezone,
        }).format(dateOnly ? parseDateOnly(value) : new Date(value));
    }

    /** Long date, e.g. "Friday, 9 October 2026". */
    function longDate(value: string | null | undefined): string {
        return friendlyDate(value, {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        });
    }

    /** Time of day in the user's timezone, e.g. 18:30. */
    function time(value: string | null | undefined): string {
        if (!value) {
            return '';
        }

        if (/^\d{2}:\d{2}/.test(value)) {
            return value.slice(0, 5);
        }

        return new Intl.DateTimeFormat(intlLocale.value, {
            hour: '2-digit',
            minute: '2-digit',
            timeZone: preferences.value.timezone,
        }).format(new Date(value));
    }

    function dateTime(value: string | null | undefined): string {
        if (!value) {
            return '';
        }

        return `${friendlyDate(value)} · ${time(value)}`;
    }

    /** Human duration from seconds, e.g. 1h 05m or 42 min. */
    function duration(seconds: number | null | undefined): string {
        if (!seconds) {
            return '';
        }

        const hours = Math.floor(seconds / 3600);
        const minutes = Math.round((seconds % 3600) / 60);

        if (hours === 0) {
            return `${minutes} min`;
        }

        return `${hours}h ${String(minutes).padStart(2, '0')}m`;
    }

    /** Distance stored in kilometres, shown in the user's unit system. */
    function distance(km: number | string | null | undefined): string {
        if (km === null || km === undefined || km === '') {
            return '';
        }

        const value = Number(km);

        if (preferences.value.units === 'imperial') {
            return `${(value / KM_PER_MILE).toFixed(1)} mi`;
        }

        return `${value.toFixed(1)} km`;
    }

    const distanceUnit = computed(() =>
        preferences.value.units === 'imperial' ? 'mi' : 'km',
    );

    /** Relative day label for a YYYY-MM-DD date compared with `today`. */
    function relativeDay(value: string, today: string): string {
        const diff = Math.round(
            (parseDateOnly(value).getTime() - parseDateOnly(today).getTime()) /
                86_400_000,
        );

        if (diff === 0) {
            return t('Today');
        }

        if (diff === 1) {
            return t('Tomorrow');
        }

        if (diff === -1) {
            return t('Yesterday');
        }

        if (diff > 1 && diff < 7) {
            return t('In :count days', { count: diff });
        }

        if (diff < -1 && diff > -7) {
            return t(':count days ago', { count: Math.abs(diff) });
        }

        return friendlyDate(value);
    }

    return {
        preferences,
        intlLocale,
        date,
        friendlyDate,
        longDate,
        time,
        dateTime,
        duration,
        distance,
        distanceUnit,
        relativeDay,
    };
}
