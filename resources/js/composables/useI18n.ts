import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

export type TranslationParams = Record<string, string | number>;

/**
 * Lightweight interface translation. English strings are the keys; the
 * server shares the dictionary for the user's language (see lang/*.json).
 * Placeholders use Laravel's `:name` syntax.
 */
export function useI18n() {
    const page = usePage();

    const locale = computed(() => page.props.locale ?? 'en');
    const dictionary = computed(
        () => (page.props.translations ?? {}) as Record<string, string>,
    );

    function t(key: string, params: TranslationParams = {}): string {
        let value = dictionary.value[key] ?? key;

        for (const [name, replacement] of Object.entries(params)) {
            value = value.replaceAll(`:${name}`, String(replacement));
        }

        return value;
    }

    return { t, locale };
}
