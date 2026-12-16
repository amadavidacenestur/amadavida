import { usePage } from '@inertiajs/vue3';
import {
    Calendar,
    CalendarDays,
    BookOpen,
    LayoutGrid,
    Inbox,
    FileText,
    ClipboardList,
    Contact,
    Users,
    Wallet,
} from '@lucide/vue';
import { computed } from 'vue';
import { dashboard } from '@/routes';
import { index as adminUsers } from '@/routes/admin/users';
import { appointments, calendar, internalAppointments } from '@/routes/agenda';
import { index as clinicalRecords } from '@/routes/clinicalRecords';
import { index as consents } from '@/routes/consents';
import { index as activityCatalog } from '@/routes/therapeuticActivityCatalog';
import { own as therapeuticActivities } from '@/routes/therapeuticActivities';
import { own as patientBilling } from '@/routes/patientBilling';
import { index as intakeRequests } from '@/routes/intake';
import { clients, professionals } from '@/routes/staff';
import type { NavItem, User } from '@/types';

export function usePlatformNavigation() {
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
            ...(role === 'professional'
                ? [
                      {
                          title: 'Citas',
                          href: internalAppointments(),
                          icon: Calendar,
                      },
                      {
                          title: 'Pacientes',
                          href: clinicalRecords(),
                          icon: ClipboardList,
                      },
                      {
                          title: 'Catálogo de actividades',
                          href: activityCatalog(),
                          icon: BookOpen,
                      },
                  ]
                : []),
            ...(role === 'applicant'
                ? [
                      {
                          title: 'Pagos y saldos',
                          href: patientBilling(),
                          icon: Wallet,
                      },
                  ]
                : []),
            ...(role === 'applicant' || role === 'professional'
                ? [
                      {
                          title: 'Consentimientos',
                          href: consents(),
                          icon: FileText,
                      },
                  ]
                : []),
            ...(role === 'applicant'
                ? [
                      {
                          title: 'Mis actividades',
                          href: therapeuticActivities(),
                          icon: ClipboardList,
                      },
                  ]
                : []),
            ...(role === 'assistant'
                ? [
                      {
                          title: 'Citas',
                          href: internalAppointments(),
                          icon: Calendar,
                      },
                      {
                          title: 'Solicitudes',
                          href: intakeRequests(),
                          icon: Inbox,
                      },
                      { title: 'Pacientes', href: clients(), icon: Users },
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
                          title: 'Usuarios',
                          href: adminUsers(),
                          icon: Users,
                      },
                      {
                          title: 'Catálogo de actividades',
                          href: activityCatalog(),
                          icon: BookOpen,
                      },
                  ]
                : []),
        ];
    });

    return { mainNavItems };
}
