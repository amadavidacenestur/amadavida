<script setup lang="ts">
import { Head, setLayoutProps } from '@inertiajs/vue3';
import { createColumnHelper } from '@tanstack/vue-table';
import DataTable from '@/components/DataTable.vue';
import MobileTableRow from '@/components/MobileTableRow.vue';
import type { DataTableFeatures } from '@/components/dataTableFeatures';
import { index, show } from '@/routes/admin/users';
import { create } from '@/routes/staff';
import { accountRoles, formatLastLogin } from '@/lib/adminUsers';
import type { AdminUser } from '@/lib/adminUsers';

defineProps<{ users: AdminUser[] }>();

setLayoutProps({
    breadcrumbs: [{ title: 'Usuarios', href: index() }],
    actionLink: {
        title: 'Crear usuario',
        href: create(),
        showMobileLabel: true,
    },
});

const column = createColumnHelper<DataTableFeatures, AdminUser>();
const columns = column.columns([
    column.accessor('name', { header: 'Nombre', sortFn: 'text' }),
    column.accessor('email', { header: 'Correo', sortFn: 'text' }),
    column.accessor((user) => accountRoles[user.role], {
        id: 'role',
        header: 'Rol',
        filterFn: 'equalsString',
        sortFn: 'text',
    }),
    column.accessor('lastLoginAt', {
        header: 'Último inicio de sesión',
        sortFn: 'text',
        cell: ({ row }) => formatLastLogin(row.original.lastLoginAt),
    }),
    column.accessor((user) => (user.active ? 'Activa' : 'Por activar'), {
        id: 'status',
        header: 'Cuenta',
    }),
]);
</script>

<template>
    <Head title="Usuarios" />
    <section class="min-w-0 p-4 sm:p-6">
        <DataTable
            :data="users"
            :columns="columns"
            :row-href="(user) => show.url(user.id)"
            :filters="[
                {
                    id: 'role',
                    label: 'Rol',
                    mobileChips: true,
                    options: Object.values(accountRoles).map((label) => ({
                        label,
                        value: label,
                    })),
                },
            ]"
            search-label="Buscar por nombre o correo"
            empty-message="No hay usuarios para mostrar."
        >
            <template #mobile="{ rows }">
                <ul>
                    <MobileTableRow
                        v-for="user in rows"
                        :key="user.id"
                        :href="show.url(user.id)"
                        :title="user.name"
                        :subtitle="user.email"
                        :status="accountRoles[user.role]"
                        :metadata="formatLastLogin(user.lastLoginAt)"
                    />
                </ul>
            </template>
        </DataTable>
    </section>
</template>
