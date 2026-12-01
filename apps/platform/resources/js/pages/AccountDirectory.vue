<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { CircleCheck, Clock3 } from '@lucide/vue';
import { h } from 'vue';
import { createColumnHelper } from '@tanstack/vue-table';
import DataTable from '@/components/DataTable.vue';
import StatusIcon from '@/components/StatusIcon.vue';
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

function accountStatus(active: boolean) {
    return active
        ? { label: 'Activa', icon: CircleCheck, color: 'text-emerald-700' }
        : {
              label: 'Pendiente de activación',
              icon: Clock3,
              color: 'text-amber-700',
          };
}

function appointmentLink(id: number) {
    return internalAppointments({
        query: {
            request: 1,
            [isProfessional ? 'professional_id' : 'client_id']: id,
        },
    });
}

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
                        :href="appointmentLink(row.id)"
                        :aria-label="`Registrar cita para ${row.name}`"
                        >Registrar cita</Link
                    >
                </Button>
            </template>
            <template #mobile="{ rows }">
                <ul>
                    <li
                        v-for="row in rows"
                        :key="row.id"
                        class="grid gap-4 text-sm wrap-anywhere"
                    >
                        <div class="grid gap-2">
                            <strong>{{ row.name }}</strong>
                            <StatusIcon
                                v-bind="accountStatus(row.active)"
                                show-label
                            />
                        </div>
                        <dl class="grid gap-1 border-t pt-3">
                            <dt
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Correo electrónico
                            </dt>
                            <dd>{{ row.email }}</dd>
                        </dl>
                        <div class="flex justify-end border-t pt-3">
                            <Button as-child variant="outline" class="min-h-11">
                                <Link
                                    :href="appointmentLink(row.id)"
                                    :aria-label="`Registrar cita para ${row.name}`"
                                    >Registrar cita</Link
                                >
                            </Button>
                        </div>
                    </li>
                </ul>
            </template>
        </DataTable>
    </section>
</template>
