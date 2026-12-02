<script setup lang="ts">
import { Empty, EmptyDescription } from '@/components/ui/empty';
import { Head, Link } from '@inertiajs/vue3';
import { Bell } from '@lucide/vue';
import { usePushDevice } from '@/composables/usePushDevice';
import type { PushDeviceSettings } from '@/composables/usePushDevice';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import AssistantDashboard from '@/components/AssistantDashboard.vue';
import ProfessionalDashboard from '@/components/ProfessionalDashboard.vue';
import type {
    AssistantDashboardData,
    ProfessionalDashboardData,
} from '@/types/appointments';
import AppointmentStatusIcon from '@/components/AppointmentStatusIcon.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { describeDate, describeMoment } from '@/lib/localDate';
import { dashboard } from '@/routes';
import { index as adminUsers } from '@/routes/admin/users';
import { create as createStaff } from '@/routes/staff';
import {
    appointments,
    internalAppointments,
    showAppointment,
} from '@/routes/agenda';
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
                : null,
            headerDescription: staffDashboard
                ? `${describeDate(staffDashboard.date)} · Hora de Quito`
                : undefined,
        };
    },
});
</script>

<template>
    <Head title="Panel" />

    <div
        v-if="ready && pushDevice.publicKey && !pushEnabled"
        class="px-4 pt-4 sm:px-8 sm:pt-6"
        :class="{ 'mx-auto max-w-4xl': clientDashboard }"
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
        class="mx-auto grid max-w-4xl gap-7 p-4 sm:p-8"
    >
        <header class="grid gap-2">
            <h1 class="text-2xl font-semibold">Mi atención</h1>
            <p
                v-if="clientDashboard.professional"
                class="text-sm text-muted-foreground"
            >
                Profesional asignado ·
                <strong>{{ clientDashboard.professional }}</strong>
            </p>
            <p v-else class="text-sm text-muted-foreground">
                Amada Vida coordinará tu primera cita.
            </p>
            <Button
                v-if="clientDashboard.professional"
                as-child
                class="mt-1 min-h-11 w-full sm:w-fit"
            >
                <Link :href="appointments({ query: { request: 1 } })"
                    >Solicitar cita</Link
                >
            </Button>
        </header>

        <section class="grid gap-3 border-t pt-5">
            <h2 class="text-lg font-semibold">Próximas citas</h2>
            <Empty
                v-if="!clientDashboard.upcoming.length"
                class="border p-4 md:p-5"
            >
                <EmptyDescription
                    >Todavía no tienes citas confirmadas
                    próximas.</EmptyDescription
                >
            </Empty>
            <ul v-else class="divide-y">
                <li
                    v-for="appointment in clientDashboard.upcoming"
                    :key="appointment.id"
                >
                    <Link
                        :href="
                            showAppointment(appointment.id, {
                                query: { from: 'dashboard' },
                            })
                        "
                        class="flex min-h-12 items-center justify-between gap-2 py-2 text-sm hover:text-primary"
                    >
                        <span>
                            <strong class="block">{{
                                appointment.name
                            }}</strong>
                            <time :datetime="appointment.starts_at">{{
                                describeMoment(appointment.starts_at)
                            }}</time>
                        </span>
                        <span class="shrink-0 text-xs">Ver cita</span>
                    </Link>
                </li>
            </ul>
        </section>

        <section class="grid gap-3 border-t pt-5">
            <h2 class="text-lg font-semibold">Citas pendientes de pago</h2>
            <Empty
                v-if="!clientDashboard.pending.length"
                class="border p-4 md:p-5"
            >
                <EmptyDescription>No tienes pagos pendientes.</EmptyDescription>
            </Empty>
            <ul v-else class="divide-y">
                <li
                    v-for="appointment in clientDashboard.pending"
                    :key="appointment.id"
                >
                    <Link
                        :href="
                            showAppointment(appointment.id, {
                                query: { from: 'dashboard' },
                            })
                        "
                        class="grid min-h-12 gap-1 py-2 text-sm hover:text-primary"
                    >
                        <strong>{{ appointment.name }}</strong>
                        <time :datetime="appointment.starts_at">{{
                            describeMoment(appointment.starts_at)
                        }}</time>
                        <small
                            v-if="appointment.held_until"
                            class="text-muted-foreground"
                        >
                            Vence el
                            {{ describeMoment(appointment.held_until) }}
                        </small>
                        <AppointmentStatusIcon
                            :status="appointment.status"
                            :has-transfer="appointment.has_transfer"
                            inline
                        />
                    </Link>
                </li>
            </ul>
            <Button as-child variant="outline" class="min-h-11 w-full sm:w-fit">
                <Link :href="appointments()">Ver todas mis citas</Link>
            </Button>
        </section>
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
