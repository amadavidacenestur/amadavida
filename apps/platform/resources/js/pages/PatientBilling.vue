<script setup lang="ts">
import { Head, setLayoutProps } from '@inertiajs/vue3';
import PatientAccountBalance from '@/components/PatientAccountBalance.vue';
import { dashboard } from '@/routes';
import { forPatient, own } from '@/routes/patientBilling';
import { clients, showClient } from '@/routes/staff';
import type { PatientAccountBalance as Balance } from '@/types/appointments';

const props = defineProps<{
    balance: Balance;
    patient: { id: number; name: string } | null;
}>();
setLayoutProps({
    breadcrumbs: [
        ...(props.patient
            ? [
                  { title: 'Pacientes', href: clients() },
                  {
                      title: props.patient.name,
                      href: showClient(props.patient.id),
                  },
              ]
            : [{ title: 'Panel', href: dashboard() }]),
        {
            title: 'Pagos y saldos',
            href: props.patient ? forPatient(props.patient.id) : own(),
        },
    ],
});
</script>

<template>
    <Head title="Pagos y saldos" />
    <div class="mx-auto grid w-full max-w-3xl gap-4 p-4 sm:p-6">
        <h1 class="sr-only">Pagos y saldos</h1>
        <PatientAccountBalance
            :balance="balance"
            :internal="Boolean(patient)"
        />
    </div>
</template>
