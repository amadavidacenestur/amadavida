<script setup lang="ts">
import { Empty, EmptyDescription } from '@/components/ui/empty';
import { Head, Link } from '@inertiajs/vue3';
import {
    Bell,
    CalendarDays,
    FileText,
    PackageCheck,
    Wallet,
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
import { describeDate, describeShortMoment } from '@/lib/localDate';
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
        carePackages: {
            id: number;
            sessions: number;
            completed: number;
            available: number;
            discountConfirmed: boolean | null;
            minimumAdvance: string;
        }[];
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

        <section
            v-if="clientDashboard.carePackages.length"
            class="grid gap-3 border-t pt-4"
            aria-labelledby="dashboard-care-packages"
        >
            <h2
                id="dashboard-care-packages"
                class="flex items-center gap-2 text-lg font-semibold"
            >
                <PackageCheck class="size-5 text-primary" aria-hidden="true" />
                Mis paquetes
            </h2>
            <ul class="divide-y border-y">
                <li
                    v-for="entry in clientDashboard.carePackages"
                    :key="entry.id"
                    class="grid gap-1 py-3 text-sm"
                >
                    <strong
                        >Paquete de {{ entry.sessions }}
                        {{
                            entry.sessions === 1 ? 'sesión' : 'sesiones'
                        }}</strong
                    >
                    <p>
                        {{ entry.completed }} realizadas ·
                        {{ entry.available }} disponibles para reservar
                    </p>
                    <p
                        v-if="entry.discountConfirmed === null"
                        class="text-muted-foreground"
                    >
                        Para conservar el descuento, confirma un abono de al
                        menos USD {{ entry.minimumAdvance }} (50 %) antes de que
                        se registre la primera sesión realizada.
                    </p>
                    <p
                        v-else-if="entry.discountConfirmed"
                        class="text-muted-foreground"
                    >
                        El descuento se aplica a las sesiones realizadas.
                    </p>
                    <p v-else class="text-muted-foreground">
                        Las sesiones realizadas se cobran a tarifa individual.
                    </p>
                </li>
            </ul>
            <p class="text-sm text-muted-foreground">
                Reservar con paquete ocupa una sesión. El cargo se genera cuando
                se registra que la sesión se realizó. El pago individual
                requiere confirmación en un plazo de 12 horas.
            </p>
            <Button
                as-child
                variant="outline"
                class="min-h-18 w-full flex-col gap-1 sm:w-fit"
            >
                <Link :href="patientBilling()"
                    ><Wallet aria-hidden="true" /> Ver pagos y saldos</Link
                >
            </Button>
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
                            appointmentStatusLabel(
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
