<script setup lang="ts">
import { Empty, EmptyDescription } from '@/components/ui/empty';
import { ClipboardList } from '@lucide/vue';
import { own as activities } from '@/routes/therapeuticActivities';
import { Head, Link } from '@inertiajs/vue3';
import {
    Bell,
    CalendarDays,
    FileText,
    PackageCheck,
    ChevronRight,
} from '@lucide/vue';
import { usePushDevice } from '@/composables/usePushDevice';
import type { PushDeviceSettings } from '@/composables/usePushDevice';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import AssistantDashboard from '@/components/AssistantDashboard.vue';
import ProfessionalDashboard from '@/components/ProfessionalDashboard.vue';
import type {
    AssistantDashboardData,
    ProfessionalDashboardData,
} from '@/types/appointments';
import MobileTableRow from '@/components/MobileTableRow.vue';
import AppointmentStatusIcon from '@/components/AppointmentStatusIcon.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    describeCompactDate,
    describeDate,
    describeShortMoment,
} from '@/lib/localDate';
import { dashboard } from '@/routes';
import { index as adminUsers } from '@/routes/admin/users';
import { create as createStaff } from '@/routes/staff';
import {
    appointments,
    internalAppointments,
    showAppointment,
} from '@/routes/agenda';
import { own as patientBilling } from '@/routes/patientBilling';
import { index as consents } from '@/routes/consents';
import { appointmentStatusLabel } from '@/types/appointments';
import type { AppointmentEntry } from '@/types/appointments';

const props = defineProps<{
    pushDevice: PushDeviceSettings;
    administratorDashboard?: {
        assistants: number;
        professionals: number;
        clients: number;
        pendingInvitations: number;
        recentIntakes: number;
        recentAppointments: number;
        recentConfirmedAppointments: number;
    } | null;
    professionalDashboard?: ProfessionalDashboardData | null;
    assistantDashboard?: AssistantDashboardData | null;
    clientDashboard?: {
        professional: string | null;
        upcoming: AppointmentEntry[];
        pending: AppointmentEntry[];
        pendingConsents: number;
        pendingActivities: {
            id: number;
            title: string;
            dueOn: string | null;
            hasProgress: boolean;
        }[];
        activeCarePackage: {
            expiresOn: string | null;
            sessions: number;
            completed: number;
            available: number;
            discountConfirmed: boolean | null;
            minimumAdvance: string;
            requiresMinimumAdvance: boolean;
        } | null;
    } | null;
}>();

const { busy, ready, message, pushEnabled, enablePush } = usePushDevice(
    () => props.pushDevice,
    true,
);

defineOptions({
    layout: (props: {
        professionalDashboard?: ProfessionalDashboardData | null;
        assistantDashboard?: AssistantDashboardData | null;
        clientDashboard?: { professional: string | null } | null;
    }) => {
        const staffDashboard =
            props.professionalDashboard ?? props.assistantDashboard;
        return {
            breadcrumbs: [
                {
                    title: staffDashboard?.name ?? 'Panel',
                    href: dashboard(),
                },
            ],
            actionLink: props.professionalDashboard
                ? {
                      title: 'Registrar cita',
                      href: internalAppointments({ query: { request: 1 } }),
                      showMobileLabel: true,
                  }
                : props.clientDashboard?.professional
                  ? {
                        title: 'Solicitar cita',
                        href: appointments({ query: { request: 1 } }),
                        showMobileLabel: true,
                    }
                  : null,
            headerDescription: staffDashboard
                ? `${describeDate(staffDashboard.date)} · Hora de Quito`
                : (props.clientDashboard?.professional ?? undefined),
        };
    },
});
</script>

<template>
    <Head title="Panel" />

    <div
        v-if="ready && pushDevice.publicKey && !pushEnabled"
        class="px-4 pt-4 sm:px-8 sm:pt-6"
    >
        <section
            aria-labelledby="push-widget-title"
            class="grid gap-3 rounded-xl border border-border bg-muted p-4 sm:grid-cols-[1fr_auto] sm:items-center sm:gap-5"
        >
            <div class="flex items-start gap-3">
                <span class="rounded-full bg-primary/10 p-2 text-primary">
                    <Bell class="size-5" aria-hidden="true" />
                </span>
                <div class="grid gap-1">
                    <h2 id="push-widget-title" class="font-semibold">
                        Recibe avisos en este dispositivo
                    </h2>
                    <p class="text-sm text-muted-foreground">
                        <template v-if="assistantDashboard">
                            Entérate cuando llegue una solicitud, se registre un
                            pago o se derive a un cliente, aunque no tengas
                            abierto el panel.
                        </template>
                        <template v-else-if="professionalDashboard">
                            Recibe avisos sobre nuevas citas, confirmaciones y
                            derivaciones a tu cargo, aunque no tengas abierto el
                            panel.
                        </template>
                        <template v-else>
                            Cuando haya una notificación para tu cuenta, podrás
                            verla en este dispositivo aunque no tengas abierto
                            el panel.
                        </template>
                    </p>
                </div>
            </div>
            <Button
                type="button"
                class="min-h-11 w-full sm:w-fit"
                :disabled="busy"
                @click="enablePush"
            >
                {{
                    busy
                        ? 'Activando notificaciones…'
                        : 'Activar notificaciones'
                }}
            </Button>
            <p
                v-if="message"
                role="alert"
                class="text-sm text-destructive sm:col-span-full"
            >
                {{ message }}
            </p>
        </section>
    </div>

    <section
        v-if="clientDashboard"
        class="mx-auto grid w-full max-w-6xl gap-6 p-4 sm:p-8"
    >
        <h1 class="sr-only">Panel del cliente</h1>
        <p
            v-if="!clientDashboard.professional"
            class="text-sm text-muted-foreground"
        >
            Amada Vida coordinará tu primera cita.
        </p>

        <Link
            v-if="clientDashboard.activeCarePackage"
            :href="patientBilling()"
            class="grid grid-cols-[auto_minmax(0,1fr)_auto] items-start gap-2 rounded-lg border bg-background px-2.5 py-2 text-sm transition-colors hover:bg-accent/50 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        >
            <span
                class="grid size-7 place-items-center rounded-full bg-primary/10 text-primary"
            >
                <PackageCheck class="size-4" aria-hidden="true" />
            </span>
            <div class="grid gap-1">
                <h2 class="font-semibold">
                    Paquete de {{ clientDashboard.activeCarePackage.sessions }}
                    {{
                        clientDashboard.activeCarePackage.sessions === 1
                            ? 'sesión'
                            : 'sesiones'
                    }}
                </h2>
                <p
                    v-if="clientDashboard.activeCarePackage.expiresOn"
                    class="text-xs text-muted-foreground"
                >
                    Vence el
                    {{
                        describeCompactDate(
                            clientDashboard.activeCarePackage.expiresOn,
                        )
                    }}
                </p>
                <p class="text-xs text-muted-foreground">
                    {{ clientDashboard.activeCarePackage.completed }} realizadas
                    ·
                    {{ clientDashboard.activeCarePackage.available }}
                    disponibles para reservar
                </p>
                <div
                    v-if="
                        clientDashboard.activeCarePackage.requiresMinimumAdvance
                    "
                    class="my-1 grid gap-1 rounded-md border border-primary/20 bg-primary/10 px-3 py-2.5"
                >
                    <p class="font-semibold text-primary">
                        Abono mínimo del 50 % · USD
                        {{ clientDashboard.activeCarePackage.minimumAdvance }}
                    </p>
                    <p class="text-sm">
                        Para conservar el descuento, el abono debe estar
                        confirmado antes de que se registre la primera sesión
                        realizada.
                    </p>
                </div>
                <p
                    v-else-if="
                        clientDashboard.activeCarePackage.discountConfirmed
                    "
                    class="text-xs text-muted-foreground"
                >
                    El descuento se aplica a las sesiones realizadas.
                </p>
                <p
                    v-else-if="
                        clientDashboard.activeCarePackage.discountConfirmed ===
                        false
                    "
                    class="text-xs text-muted-foreground"
                >
                    Las sesiones realizadas se cobran a tarifa individual.
                </p>
                <span class="text-xs font-medium text-primary"
                    >Ver pagos y saldos</span
                >
            </div>
            <ChevronRight
                class="mt-1 size-4 text-muted-foreground"
                aria-hidden="true"
            />
        </Link>

        <section
            class="grid gap-3 border-t pt-4"
            aria-labelledby="dashboard-activities"
        >
            <div class="grid gap-2 sm:flex sm:items-center sm:justify-between">
                <h2
                    id="dashboard-activities"
                    class="flex items-center gap-2 text-lg font-semibold"
                >
                    <ClipboardList
                        class="size-5 text-primary"
                        aria-hidden="true"
                    />
                    Actividades pendientes
                </h2>
                <Button
                    as-child
                    variant="outline"
                    class="min-h-11 w-full sm:w-fit"
                >
                    <Link :href="activities()">Ver mis actividades</Link>
                </Button>
            </div>
            <Empty
                v-if="!clientDashboard.pendingActivities.length"
                class="border"
            >
                <EmptyDescription
                    >No tienes actividades pendientes.</EmptyDescription
                >
            </Empty>
            <ul v-else class="grid gap-2">
                <MobileTableRow
                    v-for="entry in clientDashboard.pendingActivities"
                    :key="entry.id"
                    :href="activities.url({ query: { activity: entry.id } })"
                    :title="entry.title"
                    :status="entry.hasProgress ? 'En curso' : 'Pendiente'"
                    :subtitle="
                        entry.dueOn
                            ? `Entrega · ${describeCompactDate(entry.dueOn)}`
                            : undefined
                    "
                >
                    <template #icon>
                        <span
                            class="grid size-7 place-items-center rounded-full bg-accent text-primary"
                        >
                            <ClipboardList
                                class="size-3.5"
                                aria-hidden="true"
                            />
                        </span>
                    </template>
                </MobileTableRow>
            </ul>
        </section>
        <ul v-if="clientDashboard.pendingConsents" class="grid gap-2">
            <MobileTableRow
                :href="consents.url()"
                title="Consentimientos por entregar"
                :status="String(clientDashboard.pendingConsents)"
                subtitle="Consulta los formularios asignados por tu profesional."
            >
                <template #icon>
                    <span
                        class="grid size-7 place-items-center rounded-full bg-accent text-primary"
                        ><FileText class="size-3.5" aria-hidden="true"
                    /></span>
                </template>
            </MobileTableRow>
        </ul>
        <div
            class="grid gap-6 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)] lg:items-start lg:gap-x-8"
        >
            <section
                v-for="section in [
                    {
                        id: 'upcoming',
                        title: 'Próximas citas',
                        entries: clientDashboard.upcoming,
                        empty: 'Todavía no tienes citas confirmadas próximas.',
                    },
                    {
                        id: 'pending',
                        title: 'Citas pendientes de pago',
                        entries: clientDashboard.pending,
                        empty: 'No tienes pagos pendientes.',
                    },
                ]"
                :key="section.id"
                :aria-labelledby="`client-${section.id}`"
                class="grid min-w-0 content-start gap-3 border-t pt-4"
            >
                <div class="flex items-center gap-2">
                    <CalendarDays
                        class="size-5 shrink-0 text-primary"
                        aria-hidden="true"
                    />
                    <h2
                        :id="`client-${section.id}`"
                        class="text-lg font-semibold"
                    >
                        {{ section.title }}
                    </h2>
                </div>
                <Empty v-if="!section.entries.length" class="border p-4 md:p-5">
                    <EmptyDescription>{{ section.empty }}</EmptyDescription>
                </Empty>
                <ul v-else class="grid gap-2">
                    <MobileTableRow
                        v-for="appointment in section.entries"
                        :key="appointment.id"
                        :href="
                            showAppointment.url(appointment.id, {
                                query: { from: 'dashboard' },
                            })
                        "
                        :title="appointment.name"
                        :status="
                            appointment.has_outstanding_balance &&
                            !appointment.has_transfer
                                ? 'Saldo pendiente'
                                : appointmentStatusLabel(
                                      appointment.status,
                                      appointment.has_transfer,
                                  )
                        "
                        :compact-status="
                            appointment.has_transfer && section.id === 'pending'
                                ? 'En revisión'
                                : undefined
                        "
                        :metadata="describeShortMoment(appointment.starts_at)"
                        :trailing="
                            appointment.held_until
                                ? `Vence ${describeShortMoment(appointment.held_until)}`
                                : undefined
                        "
                    >
                        <template #icon>
                            <AppointmentStatusIcon
                                :status="appointment.status"
                                icon-only
                            />
                        </template>
                    </MobileTableRow>
                </ul>
            </section>
        </div>
        <Button as-child variant="outline" class="min-h-11 w-full sm:w-fit">
            <Link :href="appointments()">Ver todas mis citas</Link>
        </Button>
    </section>

    <ProfessionalDashboard
        v-else-if="professionalDashboard"
        :data="professionalDashboard"
    />

    <AssistantDashboard
        v-else-if="assistantDashboard"
        :data="assistantDashboard"
    />

    <section
        v-else-if="administratorDashboard"
        class="grid max-w-5xl gap-7 p-4 sm:p-8"
    >
        <header
            class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
        >
            <h1 class="text-2xl font-semibold">Uso de la plataforma</h1>
            <div class="grid gap-2 sm:flex">
                <Button
                    as-child
                    variant="outline"
                    class="min-h-11 w-full sm:w-fit"
                >
                    <Link :href="adminUsers()">Ver usuarios</Link>
                </Button>
                <Button as-child class="min-h-11 w-full sm:w-fit">
                    <Link :href="createStaff()">Crear usuario</Link>
                </Button>
            </div>
        </header>
        <section class="grid gap-3">
            <h2 class="text-lg font-semibold">Cuentas registradas</h2>
            <dl class="grid grid-cols-2 gap-4 border-t py-4 lg:grid-cols-4">
                <div
                    v-for="[label, total] in [
                        ['Asistentes', administratorDashboard.assistants],
                        ['Profesionales', administratorDashboard.professionals],
                        ['Clientes', administratorDashboard.clients],
                        [
                            'Pendientes de activación',
                            administratorDashboard.pendingInvitations,
                        ],
                    ]"
                    :key="label"
                >
                    <dt class="text-sm text-muted-foreground">{{ label }}</dt>
                    <dd class="text-2xl font-semibold tabular-nums">
                        {{ total }}
                    </dd>
                </div>
            </dl>
        </section>
        <section class="grid gap-3">
            <h2 class="text-lg font-semibold">
                Actividad de los últimos 30 días
            </h2>
            <dl class="grid grid-cols-2 gap-4 border-t py-4 sm:grid-cols-3">
                <div
                    v-for="[label, total] in [
                        [
                            'Solicitudes recibidas',
                            administratorDashboard.recentIntakes,
                        ],
                        [
                            'Citas registradas',
                            administratorDashboard.recentAppointments,
                        ],
                        [
                            'De esas citas, confirmadas',
                            administratorDashboard.recentConfirmedAppointments,
                        ],
                    ]"
                    :key="label"
                >
                    <dt class="text-sm text-muted-foreground">{{ label }}</dt>
                    <dd class="text-2xl font-semibold tabular-nums">
                        {{ total }}
                    </dd>
                </div>
            </dl>
        </section>
    </section>

    <section v-else class="p-4 sm:p-8">
        <Card class="max-w-3xl bg-muted">
            <CardContent class="space-y-4 px-6 sm:px-9">
                <AppLogoIcon />
                <h1 class="font-serif text-3xl sm:text-4xl">
                    Bienvenido a Amada Vida
                </h1>
                <p class="text-muted-foreground">
                    Utiliza el menú para acceder a las funciones de tu cuenta.
                </p>
            </CardContent>
        </Card>
    </section>
</template>
