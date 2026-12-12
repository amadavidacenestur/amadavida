<script setup lang="ts">
import PatientIdentificationFields from '@/components/PatientIdentificationFields.vue';
import { identification as saveIdentification } from '@/routes/profile';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import ManagementConfirmation from '@/components/ManagementConfirmation.vue';
import { useManagementConfirmation } from '@/composables/useManagementConfirmation';
import { availability, calendar, internalAppointments } from '@/routes/agenda';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Perfil',
                href: edit(),
            },
        ],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const isProfessional = computed(() => user.value.role === 'professional');
const identificationProps = defineProps<{
    identificationFields: Record<string, string> | null;
    identificationOptions: Record<string, string[]>;
    identification: Record<string, string | null> | null;
}>();
const identificationForm = useForm({
    identification: Object.fromEntries(
        Object.keys(identificationProps.identificationFields ?? {}).map(
            (field) => [
                field,
                identificationProps.identification?.[field] ?? '',
            ],
        ),
    ),
});
const form = useForm({ name: user.value.name, email: user.value.email });
const {
    action,
    validating,
    error: confirmationError,
    review,
    confirm,
    cancel,
} = useManagementConfirmation();

function saveProfile() {
    form.patch(ProfileController.update.url(), {
        preserveScroll: true,
        onSuccess: () => form.defaults(),
    });
}

function reviewProfile() {
    if (!isProfessional.value) {
        saveProfile();
        return;
    }

    void review(
        {
            title: 'Guardar cambios de perfil',
            description:
                'Se actualizarán tus datos. Si cambias el correo, tendrás que verificarlo de nuevo.',
            apply: saveProfile,
        },
        {
            url: ProfileController.update.url(),
            method: 'patch',
            data: () => form.data(),
            setErrors: (errors) => form.clearErrors().setError(errors),
        },
    );
}
function reviewVerificationEmail() {
    void review({
        title: 'Reenviar correo de verificación',
        description: `Enviaremos un nuevo enlace de verificación a ${user.value.email}.`,
        apply: () => router.post(send.url(), {}, { preserveScroll: true }),
    });
}
</script>

<template>
    <Head title="Perfil" />

    <h1 class="sr-only">Perfil</h1>

    <section v-if="isProfessional" class="mb-6 grid gap-3">
        <h2 class="text-lg font-semibold">Gestión profesional</h2>
        <div class="grid gap-2 sm:flex sm:flex-wrap">
            <Button as-child variant="outline"
                ><Link :href="calendar()">Agenda</Link></Button
            >
            <Button as-child variant="outline"
                ><Link :href="internalAppointments()">Citas</Link></Button
            >
            <Button as-child variant="outline"
                ><Link :href="availability()"
                    >Configurar disponibilidad</Link
                ></Button
            >
        </div>
    </section>

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="Datos del perfil"
            description="Actualiza tu nombre y correo electrónico."
        />

        <form novalidate class="space-y-6" @submit.prevent="reviewProfile">
            <div class="grid gap-2">
                <Label for="name">Nombre</Label>
                <Input
                    id="name"
                    class="mt-1 block w-full"
                    name="name"
                    v-model="form.name"
                    required
                    autocomplete="name"
                    placeholder="Nombre completo"
                />
                <InputError class="mt-2" :message="form.errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Correo electrónico</Label>
                <Input
                    id="email"
                    type="email"
                    class="mt-1 block w-full"
                    name="email"
                    v-model="form.email"
                    required
                    autocomplete="username"
                    placeholder="Correo electrónico"
                />
                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div v-if="page.props.mustVerifyEmail && !user.email_verified_at">
                <p class="-mt-4 text-sm text-muted-foreground">
                    Tu correo electrónico está pendiente de verificación.
                    <Button
                        v-if="isProfessional"
                        type="button"
                        variant="ghost"
                        class="px-1 text-sm text-primary"
                        @click="reviewVerificationEmail"
                    >
                        Reenviar correo de verificación
                    </Button>
                    <Link
                        v-else
                        :href="send()"
                        as="button"
                        class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current!"
                    >
                        Reenviar correo de verificación.
                    </Link>
                </p>

                <div
                    v-if="page.props.status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-green-600"
                >
                    Enviamos un nuevo enlace de verificación a tu correo.
                </div>
            </div>

            <div class="flex items-center gap-4">
                <Button
                    :disabled="form.processing || validating"
                    data-test="update-profile-button"
                    >Guardar</Button
                >
            </div>
        </form>

        <form
            v-if="identificationFields"
            novalidate
            class="grid gap-4 border-t pt-6"
            @submit.prevent="
                identificationForm.put(saveIdentification.url(), {
                    preserveScroll: true,
                })
            "
        >
            <h2 class="text-lg font-semibold">Identificación</h2>
            <PatientIdentificationFields
                v-model="identificationForm.identification"
                :fields="identificationFields"
                :options="identificationOptions"
                :errors="identificationForm.errors"
            />
            <Button
                type="submit"
                class="w-full sm:w-fit"
                :disabled="identificationForm.processing"
            >
                Guardar identificación
            </Button>
        </form>
    </div>

    <InputError :message="confirmationError" />
    <ManagementConfirmation
        :action="action"
        @confirm="confirm"
        @cancel="cancel"
    />
    <DeleteUser :validate-before-confirm="isProfessional" />
</template>
