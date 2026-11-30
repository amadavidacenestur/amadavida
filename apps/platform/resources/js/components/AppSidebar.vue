<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BookOpen,
    Calendar,
    CalendarDays,
    FolderGit2,
    LayoutGrid,
    Receipt,
    UserPlus,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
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
import { appointments, availability, payments } from '@/routes/agenda';
import { create as createStaff } from '@/routes/staff';
import type { NavItem, User } from '@/types';

const page = usePage();
const agendaNavItems: Partial<Record<User['role'], NavItem>> = {
    applicant: { title: 'Mis citas', href: appointments(), icon: Calendar },
    professional: {
        title: 'Mi disponibilidad',
        href: availability(),
        icon: CalendarDays,
    },
    assistant: {
        title: 'Verificación de pagos',
        href: payments(),
        icon: Receipt,
    },
};

const mainNavItems = computed<NavItem[]>(() => {
    const role = page.props.auth.user?.role;
    const agendaItem = role ? agendaNavItems[role] : undefined;
    const canCreateStaff = role === 'assistant' || role === 'administrator';

    return [
        { title: 'Panel', href: dashboard(), icon: LayoutGrid },
        ...(agendaItem ? [agendaItem] : []),
        ...(canCreateStaff
            ? [
                  {
                      title:
                          role === 'administrator'
                              ? 'Crear asistente'
                              : 'Crear cuenta',
                      href: createStaff(),
                      icon: UserPlus,
                  },
              ]
            : []),
    ];
});

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/vue-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#vue',
        icon: BookOpen,
    },
];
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
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
