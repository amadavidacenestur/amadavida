<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ref, useTemplateRef, watch } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import ManagementConfirmation from '@/components/ManagementConfirmation.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { useManagementConfirmation } from '@/composables/useManagementConfirmation';

const props = defineProps<{ validateBeforeConfirm?: boolean }>();
const passwordInput = useTemplateRef('passwordInput');
const open = ref(false);
const form = useForm({ password: '' });
const {
    action,
    validating,
    error: confirmationError,
    review,
    confirm,
    cancel,
} = useManagementConfirmation();

watch(action, (value) => {
    if (value) open.value = false;
});

function deleteAccount() {
    form.delete(ProfileController.destroy.url(), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            open.value = true;
            passwordInput.value?.focus();
        },
    });
}

function reviewDeletion() {
    if (!props.validateBeforeConfirm) {
        deleteAccount();
        return;
    }
    void review(
        {
            title: 'Eliminar cuenta',
            description:
                'Confirma que quieres eliminar tu cuenta de forma permanente.',
            apply: deleteAccount,
        },
        {
            url: ProfileController.destroy.url(),
            method: 'delete',
            data: () => form.data(),
            setErrors: (errors) => form.clearErrors().setError(errors),
        },
    );
}

function cancelDeletion() {
    open.value = false;
    form.resetAndClearErrors();
    cancel();
}
</script>

<template>
    <div class="space-y-6">
        <Heading
            variant="small"
            title="Eliminar cuenta"
            description="La eliminación de tu cuenta es permanente."
        />
        <div class="rounded-lg border border-destructive/20 p-4">
            <Dialog v-model:open="open">
                <DialogTrigger as-child>
                    <Button variant="destructive" data-test="delete-user-button"
                        >Eliminar cuenta</Button
                    >
                </DialogTrigger>
                <DialogContent as-child>
                    <form
                        novalidate
                        class="space-y-6"
                        @submit.prevent="reviewDeletion"
                    >
                        <DialogHeader>
                            <DialogTitle>{{
                                validateBeforeConfirm
                                    ? 'Verificar contraseña'
                                    : 'Confirmar eliminación de cuenta'
                            }}</DialogTitle>
                            <DialogDescription
                                >Ingresa tu contraseña actual para
                                continuar.</DialogDescription
                            >
                        </DialogHeader>
                        <div class="grid gap-2">
                            <Label for="delete-account-password"
                                >Contraseña</Label
                            >
                            <PasswordInput
                                id="delete-account-password"
                                v-model="form.password"
                                ref="passwordInput"
                                autocomplete="current-password"
                            />
                            <InputError
                                :message="
                                    form.errors.password || confirmationError
                                "
                            />
                        </div>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                @click="cancelDeletion"
                                >Cancelar</Button
                            >
                            <Button
                                type="submit"
                                variant="destructive"
                                :disabled="form.processing || validating"
                                data-test="confirm-delete-user-button"
                            >
                                {{
                                    validateBeforeConfirm
                                        ? 'Validar contraseña'
                                        : 'Eliminar cuenta'
                                }}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
        <ManagementConfirmation
            :action="action"
            @confirm="confirm"
            @cancel="cancelDeletion"
        />
    </div>
</template>
