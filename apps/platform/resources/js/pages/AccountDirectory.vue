<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { h } from 'vue';
import { createColumnHelper } from '@tanstack/vue-table';
import DataTable from '@/components/DataTable.vue';
import MobileTableRow from '@/components/MobileTableRow.vue';
import StatusIcon from '@/components/StatusIcon.vue';
import type { DataTableFeatures } from '@/components/dataTableFeatures';
import { Button } from '@/components/ui/button';
import { accountStatus, appointmentLink } from '@/lib/accountDirectory';
import {
    clients,
    create,
    professionals,
    showClient,
    showProfessional,
} from '@/routes/staff';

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

const columnWidths = {
    name: '29%',
    email: '34%',
    status: '13%',
    actions: '24%',
};

function accountDetail(id: number) {
    return isProfessional ? showProfessional.url(id) : showClient.url(id);
}

const column = createColumnHelper<DataTableFeatures, Account>();
const columns = column.columns([
    column.accessor('name', {
        header: 'Nombre',
        sortFn: 'text',
        enableHiding: false,
        cell: ({ row }) =>
            h(
                Link,
                {
                    href: accountDetail(row.original.id),
                    class: 'text-primary hover:text-primary/80',
                },
                () => row.original.name,
            ),
    }),
    column.accessor('email', { header: 'Correo electrónico', sortFn: 'text' }),
    column.accessor((row) => accountStatus(row.active).label, {
        id: 'status',
        header: 'Estado',
        cell: ({ row }) =>
            h(StatusIcon, {
                ...accountStatus(row.original.active),
                inline: true,
            }),
        filterFn: 'equalsString',
        sortFn: 'text',
    }),
    column.display({ id: 'actions', header: 'Acciones', enableHiding: false }),
]);
const filters = [
    {
        id: 'status',
        label: 'Estado',
        mobileChips: true,
        options: ['Activa', 'Pendiente de activación'].map((label) => ({
            value: label,
            label,
        })),
    },
];
</script>

<template>
    <section class="grid w-full min-w-0 gap-5 p-4 sm:p-6">
        <Head :title="title" />
        <h1 class="sr-only">{{ title }}</h1>
        <p v-if="status" role="status" class="text-sm text-muted-foreground">
            {{ status }}
        </p>

        <DataTable
            :data="accounts.data"
            :row-href="(row) => accountDetail(row.id)"
            :columns="columns"
            :column-widths="columnWidths"
            :column-alignments="{ actions: 'right' }"
            :filters="filters"
            search-label="Buscar por nombre o correo"
            :empty-message="
                isProfessional
                    ? 'Todavía no hay profesionales registrados.'
                    : 'Todavía no hay clientes registrados.'
            "
        >
            <template #actions="{ row }">
                <Button
                    as-child
                    size="sm"
                    variant="outline"
                    class="h-auto min-h-8 max-w-full whitespace-normal"
                >
                    <Link
                        :href="appointmentLink(row.id, isProfessional)"
                        :aria-label="`Registrar cita para ${row.name}`"
                        >Registrar cita</Link
                    >
                </Button>
            </template>
            <template #mobile="{ rows }">
                <ul>
                    <MobileTableRow
                        v-for="row in rows"
                        :key="row.id"
                        :href="accountDetail(row.id)"
                        :title="row.name"
                        :status="accountStatus(row.active).label"
                        :compact-status="row.active ? undefined : 'Por activar'"
                        :subtitle="row.email"
                    >
                        <template #icon>
                            <StatusIcon
                                v-bind="accountStatus(row.active)"
                                icon-only
                            />
                        </template>
                    </MobileTableRow>
                </ul>
            </template>
        </DataTable>
    </section>
</template>
