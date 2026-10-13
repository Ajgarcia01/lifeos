import type { FormDataType, UrlMethodPair } from '@inertiajs/core';
import { useForm } from '@inertiajs/vue3';
import type { Ref } from 'vue';
import { watch } from 'vue';

/**
 * Inertia form for a create/edit dialog: refills from `initial()` every time
 * the dialog opens and closes it after a successful submit.
 */
export function useResourceForm<T extends FormDataType<T>>(
    open: Ref<boolean>,
    initial: () => T,
) {
    // eslint-disable-next-line @typescript-eslint/no-explicit-any
    const form = useForm<T>(initial() as any);

    watch(open, (isOpen) => {
        if (isOpen) {
            form.defaults(initial());
            form.reset();
            form.clearErrors();
        }
    });

    function submitTo(
        route: UrlMethodPair,
        transform?: (data: T) => Record<string, unknown>,
    ) {
        form.transform((data) => (transform ? transform(data) : data));

        form.submit(route, {
            preserveScroll: true,
            onSuccess: () => (open.value = false),
        });
    }

    return { form, submitTo };
}
