<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import AppointmentStatusIcon from '@/components/AppointmentStatusIcon.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { describeMoment } from '@/lib/localDate';
import { dashboard } from '@/routes';
import { appointments, showAppointment } from '@/routes/agenda';
import type { AppointmentEntry } from '@/types/appointments';

defineProps<{
    clientDashboard?: {
        professional: string | null;
        upcoming: AppointmentEntry[];
        pending: AppointmentEntry[];
    } | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Panel', href: dashboard() }],
    },
});
</script>

<template>
    <Head title="Panel" />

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
            <p
                v-if="!clientDashboard.upcoming.length"
                class="text-sm text-muted-foreground"
            >
                Todavía no tienes citas confirmadas próximas.
            </p>
            <ul v-else class="divide-y">
                <li
                    v-for="appointment in clientDashboard.upcoming"
                    :key="appointment.id"
                >
                    <Link
                        :href="showAppointment(appointment.id)"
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
            <p
                v-if="!clientDashboard.pending.length"
                class="text-sm text-muted-foreground"
            >
                No tienes pagos pendientes.
            </p>
            <ul v-else class="divide-y">
                <li
                    v-for="appointment in clientDashboard.pending"
                    :key="appointment.id"
                >
                    <Link
                        :href="showAppointment(appointment.id)"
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
