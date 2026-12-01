<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { createColumnHelper } from '@tanstack/vue-table';
import DataTable from '@/components/DataTable.vue';
import type { DataTableFeatures } from '@/components/dataTableFeatures';
import { Button } from '@/components/ui/button';
import { internalAppointments } from '@/routes/agenda';
import { clients, create, professionals } from '@/routes/staff';

type Account = { id: number; name: string; email: string; active: boolean };

const props = defineProps<{
    accounts: { data: Account[] };
    accountRole: 'applicant' | 'professional';
    status?: string | null;
}>();

const isProfessional = props.accountRole === 'professional';
const title = isProfessional ? 'Profesionales' : 'Clientes';
const directory = isProfessional ? professionals() : clients();
setLayoutProps({
    breadcrumbs: [{ title, href: directory }],
    actionLink: {
        title: isProfessional ? 'Nuevo profesional' : 'Nuevo cliente',
        href: create({ query: { directory: props.accountRole } }),
    },
});

const column = createColumnHelper<DataTableFeatures, Account>();
const columns = column.columns([
    column.accessor('name', {
        header: 'Nombre',
        sortFn: 'text',
        enableHiding: false,
    }),
    column.accessor('email', { header: 'Correo electrónico', sortFn: 'text' }),
    column.accessor(
        (row) => (row.active ? 'Activa' : 'Pendiente de activación'),
        {
            id: 'status',
            header: 'Estado',
            filterFn: 'equalsString',
            sortFn: 'text',
        },
    ),
    column.display({ id: 'actions', header: 'Acciones', enableHiding: false }),
]);
const filters = [
    {
        id: 'status',
        label: 'Estado',
        options: ['Activa', 'Pendiente de activación'].map((label) => ({
            value: label,
            label,
        })),
    },
];
</script>

<template>
    <section class="mx-auto grid w-full max-w-5xl gap-5 p-4 sm:p-6">
        <Head :title="title" />
        <h1 class="sr-only">{{ title }}</h1>
        <p v-if="status" role="status" class="text-sm text-muted-foreground">
            {{ status }}
        </p>

        <DataTable
            :data="accounts.data"
            :columns="columns"
            :filters="filters"
            search-label="Buscar por nombre o correo"
            :empty-message="
                isProfessional
                    ? 'Todavía no hay profesionales registrados.'
                    : 'Todavía no hay clientes registrados.'
            "
        >
            <template #actions="{ row }">
                <Button as-child size="sm" variant="outline">
                    <Link
                        :href="
                            internalAppointments({
                                query: {
                                    request: 1,
                                    [isProfessional
                                        ? 'professional_id'
                                        : 'client_id']: row.id,
                                },
                            })
                        "
                        :aria-label="`Registrar cita para ${row.name}`"
                        >Registrar cita</Link
                    >
                </Button>
            </template>
        </DataTable>
    </section>
</template>
