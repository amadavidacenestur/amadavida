import { HttpResponseError } from '@inertiajs/core';
import { http } from '@inertiajs/vue3';
import { ref, shallowRef } from 'vue';

export type ManagementConfirmationDetails = {
    title: string;
    description: string;
    details?: { label: string; value: string }[];
    confirmLabel?: string;
};

type Confirmation = ManagementConfirmationDetails & { apply: () => void };
type Validation = {
    url: string;
    method: 'post' | 'put' | 'patch' | 'delete';
    data: () => object;
    setErrors: (errors: Record<string, string>) => void;
};

export function useManagementConfirmation() {
    const action = shallowRef<Confirmation | null>(null);
    const validating = ref(false);
    const error = ref('');

    async function review(confirmation: Confirmation, validation?: Validation) {
        if (validating.value || action.value) return;

        error.value = '';
        if (!validation) {
            action.value = confirmation;
            return;
        }

        validating.value = true;
        const submitted = JSON.stringify(validation.data());
        validation.setErrors({});

        try {
            const url = new URL(validation.url, window.location.origin);
            url.searchParams.set('validate_only', '1');
            const response = await http.getClient().request({
                url: url.pathname + url.search,
                method: validation.method,
                data: JSON.parse(submitted),
                headers: { Accept: 'application/json' },
            });
            if (response.status !== 204)
                throw new Error('Unexpected validation response');

            if (submitted !== JSON.stringify(validation.data())) {
                error.value =
                    'El formulario cambió. Revisa los datos antes de confirmar.';
                return;
            }

            action.value = {
                ...confirmation,
                apply: () => {
                    if (submitted !== JSON.stringify(validation.data())) {
                        error.value =
                            'El formulario cambió. Revisa los datos antes de confirmar.';
                        return;
                    }
                    confirmation.apply();
                },
            };
        } catch (failure) {
            if (
                failure instanceof HttpResponseError &&
                failure.response.status === 422
            ) {
                const body: { errors?: Record<string, string[]> } = JSON.parse(
                    failure.response.data,
                );
                validation.setErrors(
                    Object.fromEntries(
                        Object.entries(body.errors ?? {}).map(
                            ([key, messages]) => [key, messages[0]],
                        ),
                    ),
                );
            } else {
                error.value =
                    'No se pudo validar el cambio. Intenta nuevamente.';
            }
        } finally {
            validating.value = false;
        }
    }

    function confirm() {
        const pending = action.value;
        action.value = null;
        pending?.apply();
    }

    function cancel() {
        action.value = null;
    }

    return { action, validating, error, review, confirm, cancel };
}
