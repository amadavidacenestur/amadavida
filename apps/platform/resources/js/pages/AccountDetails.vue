<script setup lang="ts">
import { Wallet } from '@lucide/vue';
import { forPatient } from '@/routes/patientBilling';
import { Head, Link, setLayoutProps, useForm } from '@inertiajs/vue3';
import PatientNextAppointment from '@/components/PatientNextAppointment.vue';
import InputError from '@/components/InputError.vue';
import PatientIdentificationFields from '@/components/PatientIdentificationFields.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import StatusIcon from '@/components/StatusIcon.vue';
import { Button } from '@/components/ui/button';
import {
    clients,
    create,
    professionals,
    showClient,
    showProfessional,
    updateClientIdentification,
} from '@/routes/staff';
import { internalAppointments } from '@/routes/agenda';
import { accountStatus, appointmentLink } from '@/lib/accountDirectory';

const props = defineProps<{
    account: { id: number; name: string; email: string; active: boolean };
    accountRole: 'applicant' | 'professional';
    identificationFields?: Record<string, string>;
    identificationOptions?: Record<string, string[]>;
    identification?: Record<string, string | null>;
    nextAppointment?: {
        id: number;
        startsAt: string;
        professional: string | null;
        status: string;
        packagePaid: boolean | null;
    } | null;
}>();

const identificationForm = useForm({
    name: props.account.name,
    identification: Object.fromEntries(
        Object.keys(props.identificationFields ?? {}).map((field) => [
            field,
            props.identification?.[field] ?? '',
        ]),
    ),
});

function saveIdentification() {
    identificationForm.put(updateClientIdentification.url(props.account.id), {
        preserveScroll: true,
    });
}

const isProfessional = props.accountRole === 'professional';
const title = isProfessional
    ? 'Detalle del profesional'
    : 'Detalle del paciente';
setLayoutProps({
    actionLink: {
        title: 'Registrar cita',
        href: appointmentLink(props.account.id, isProfessional, {
            from: isProfessional ? 'professional' : 'client',
        }),
        showMobileLabel: true,
        showInMobileHeader: !isProfessional,
    },
    breadcrumbs: [
        isProfessional
            ? { title: 'Profesionales', href: professionals() }
            : { title: 'Pacientes', href: clients() },
        {
            title,
            href: (isProfessional ? showProfessional : showClient)(
                props.account.id,
            ),
        },
    ],
});
</script>

<template>
    <section class="mx-auto grid w-full max-w-3xl gap-6 p-4 sm:p-6">
        <Head :title="title" />
        <h1 class="text-xl font-semibold wrap-anywhere">{{ account.name }}</h1>
        <dl class="grid gap-4 text-sm">
            <div>
                <dt class="text-muted-foreground">Correo electrónico</dt>
                <dd class="wrap-anywhere">{{ account.email }}</dd>
            </div>
            <div>
                <dt class="mb-1 text-muted-foreground">Estado de la cuenta</dt>
                <dd>
                    <StatusIcon
                        v-bind="accountStatus(account.active)"
                        show-label
                    />
                </dd>
            </div>
        </dl>
        <PatientNextAppointment
            v-if="!isProfessional"
            :appointments="nextAppointment ? [nextAppointment] : []"
        />
        <form
            v-if="identificationFields && identificationOptions"
            novalidate
            class="grid gap-4 border-t pt-5"
            @submit.prevent="saveIdentification"
        >
            <h2 class="text-lg font-semibold">Identificación del paciente</h2>
            <div class="grid gap-2">
                <Label for="client-name">Nombres y apellidos</Label>
                <Input id="client-name" v-model="identificationForm.name" />
                <InputError :message="identificationForm.errors.name" />
            </div>
            <PatientIdentificationFields
                v-model="identificationForm.identification"
                :fields="identificationFields"
                :options="identificationOptions"
                :errors="identificationForm.errors"
            />
            <Button
                type="submit"
                class="min-h-11 w-full sm:w-fit"
                :disabled="identificationForm.processing"
            >
                Guardar identificación
            </Button>
        </form>
        <Button
            v-if="!isProfessional"
            as-child
            variant="outline"
            class="min-h-18 w-full flex-col gap-1 whitespace-normal sm:w-48"
        >
            <Link :href="forPatient(account.id)"
                ><Wallet aria-hidden="true" /> Pagos y saldos</Link
            >
        </Button>
        <div v-if="isProfessional" class="grid gap-3 border-t pt-5">
            <h2 v-if="isProfessional" class="text-lg font-semibold">
                Gestión del profesional
            </h2>
            <div class="grid gap-2 sm:flex">
                <Button
                    as-child
                    variant="outline"
                    class="min-h-11 w-full sm:w-auto"
                >
                    <Link
                        :href="
                            create({
                                query: {
                                    directory: 'applicant',
                                    professional_id: account.id,
                                },
                            })
                        "
                        >Crear perfil de paciente</Link
                    >
                </Button>
                <Button
                    v-if="isProfessional"
                    as-child
                    variant="outline"
                    class="min-h-11 w-full sm:w-auto"
                >
                    <Link
                        :href="
                            internalAppointments({
                                query: { professional_id: account.id },
                            })
                        "
                        >Ver citas</Link
                    >
                </Button>
            </div>
        </div>
    </section>
</template>
