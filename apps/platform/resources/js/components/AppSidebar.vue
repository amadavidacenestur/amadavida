<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    Calendar,
    CalendarDays,
    LayoutGrid,
    Inbox,
    Contact,
    Users,
    UserPlus,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { appointments, calendar, internalAppointments } from '@/routes/agenda';
import { index as intakeRequests } from '@/routes/intake';
import { clients, create as createStaff, professionals } from '@/routes/staff';
import type { NavItem, User } from '@/types';

const page = usePage();
const agendaNavItems: Partial<Record<User['role'], NavItem>> = {
    applicant: { title: 'Mis citas', href: appointments(), icon: Calendar },
    professional: {
        title: 'Agenda',
        href: calendar(),
        icon: CalendarDays,
    },
};

const mainNavItems = computed<NavItem[]>(() => {
    const role = page.props.auth.user?.role;
    const agendaItem = role ? agendaNavItems[role] : undefined;

    return [
        { title: 'Panel', href: dashboard(), icon: LayoutGrid },
        ...(agendaItem ? [agendaItem] : []),
        ...(role === 'assistant'
            ? [
                  {
                      title: 'Citas',
                      href: internalAppointments(),
                      icon: Calendar,
                  },
                  { title: 'Solicitudes', href: intakeRequests(), icon: Inbox },
                  { title: 'Clientes', href: clients(), icon: Users },
                  {
                      title: 'Profesionales',
                      href: professionals(),
                      icon: Contact,
                  },
              ]
            : []),
        ...(role === 'administrator'
            ? [
                  {
                      title: 'Crear asistente',
                      href: createStaff(),
                      icon: UserPlus,
                  },
              ]
            : []),
    ];
});
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
