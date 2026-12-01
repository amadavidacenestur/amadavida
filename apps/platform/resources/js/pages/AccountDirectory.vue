<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { UserRound } from '@lucide/vue';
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

const column = createColumnHelper<DataTableFeatures, Account>();
const columns = column.columns([
    column.accessor('name', {
        header: 'Nombre',
        sortFn: 'text',
        enableHiding: false,
    }),
    column.accessor('email', { header: 'Correo electrónico', sortFn: 'text' }),
    column.accessor((row) => accountStatus(row.active).label, {
        id: 'status',
        header: 'Estado',
        cell: ({ row }) => h(StatusIcon, accountStatus(row.original.active)),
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
    <section class="mx-auto grid w-full max-w-5xl gap-5 p-4 sm:p-6">
        <Head :title="title" />
        <h1 class="sr-only">{{ title }}</h1>
        <p v-if="status" role="status" class="text-sm text-muted-foreground">
            {{ status }}
        </p>

        <DataTable
            :data="accounts.data"
            :columns="columns"
            :column-widths="columnWidths"
            :column-alignments="{ status: 'center', actions: 'right' }"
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
                        :href="
                            isProfessional
                                ? showProfessional.url(row.id)
                                : showClient.url(row.id)
                        "
                        :title="row.name"
                        :icon="UserRound"
                    >
                        <p class="text-xs wrap-anywhere text-muted-foreground">
                            {{ row.email }}
                        </p>
                        <StatusIcon
                            v-bind="accountStatus(row.active)"
                            show-label
                            class="text-xs"
                        />
                    </MobileTableRow>
                </ul>
            </template>
        </DataTable>
    </section>
</template>
