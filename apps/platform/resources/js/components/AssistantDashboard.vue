<script setup lang="ts">
import { Empty, EmptyDescription } from '@/components/ui/empty';
import { Link } from '@inertiajs/vue3';
import { CalendarDays, Inbox, Receipt } from '@lucide/vue';
import { computed } from 'vue';
import AppointmentStatusIcon from '@/components/AppointmentStatusIcon.vue';
import MobileTableRow from '@/components/MobileTableRow.vue';
import { describeCompactDate, describeShortMoment } from '@/lib/localDate';
import {
    internalAppointments,
    payments,
    showInternalAppointment,
} from '@/routes/agenda';
import { index as intakeIndex, show as showIntake } from '@/routes/intake';
import {
    appointmentStatusLabel,
    describeSessionTime,
    type AssistantDashboardData,
} from '@/types/appointments';

import { forPatient as patientBilling } from '@/routes/patientBilling';

const props = defineProps<{ data: AssistantDashboardData }>();

const appointmentSections = computed(() => [
    {
        id: 'assistant-payments',
        title: 'Pagos por confirmar',
        icon: Receipt,
        entries: props.data.pendingPayments,
        href: payments(),
        link: 'Ver pagos',
        empty: 'No hay comprobantes pendientes de confirmar.',
    },
    {
        id: 'assistant-today',
        title: 'Citas de hoy',
        icon: CalendarDays,
        entries: props.data.today,
        href: internalAppointments({ query: { date: props.data.date } }),
        link: 'Ver citas de hoy',
        empty: 'No hay citas programadas para hoy.',
    },
]);
</script>

<template>
    <section class="mx-auto grid w-full max-w-6xl gap-6 p-4 sm:p-8">
        <h1 class="sr-only">Panel de la asistente</h1>
        <div class="grid gap-y-6 lg:grid-cols-2 lg:items-start lg:gap-x-8">
            <section
                aria-labelledby="assistant-intakes"
                class="grid min-w-0 gap-3 border-t pt-4 lg:row-span-2"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2
                        id="assistant-intakes"
                        class="flex items-center gap-2 text-lg font-semibold"
                    >
                        <Inbox
                            class="size-5 shrink-0 text-primary"
                            aria-hidden="true"
                        />
                        Solicitudes por gestionar
                    </h2>
                    <Link
                        :href="intakeIndex()"
                        class="text-sm font-medium text-primary hover:text-primary/80"
                        >Ver solicitudes</Link
                    >
                </div>
                <Empty
                    v-if="!data.pendingIntakes.length"
                    class="border p-4 md:p-5"
                >
                    <EmptyDescription
                        >No hay solicitudes pendientes de contacto o creación de
                        perfil.</EmptyDescription
                    >
                </Empty>
                <ul v-else class="grid gap-2">
                    <MobileTableRow
                        v-for="intake in data.pendingIntakes"
                        :key="intake.id"
                        :href="showIntake.url(intake.id)"
                        :title="intake.name"
                        :status="
                            intake.outcome === 'refer'
                                ? 'Derivado'
                                : intake.outcome === 'continue'
                                  ? 'Crear perfil'
                                  : 'Sin gestionar'
                        "
                        :metadata="
                            intake.receivedAt
                                ? describeShortMoment(intake.receivedAt)
                                : undefined
                        "
                    >
                        <template #icon>
                            <span
                                class="grid size-7 place-items-center rounded-full bg-accent/70 text-primary"
                            >
                                <Inbox class="size-3.5" aria-hidden="true" />
                            </span>
                        </template>
                    </MobileTableRow>
                </ul>
            </section>

            <section
                v-for="section in appointmentSections"
                :key="section.id"
                :aria-labelledby="section.id"
                class="grid min-w-0 gap-3 border-t pt-4"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2
                        :id="section.id"
                        class="flex items-center gap-2 text-lg font-semibold"
                    >
                        <component
                            :is="section.icon"
                            class="size-5 shrink-0 text-primary"
                            aria-hidden="true"
                        />
                        {{ section.title }}
                    </h2>
                    <Link
                        :href="section.href"
                        class="text-sm font-medium text-primary hover:text-primary/80"
                        >{{ section.link }}</Link
                    >
                </div>
                <Empty v-if="!section.entries.length" class="border p-4 md:p-5">
                    <EmptyDescription>{{ section.empty }}</EmptyDescription>
                </Empty>
                <ul v-else class="grid gap-2">
                    <MobileTableRow
                        v-for="entry in section.entries"
                        :key="entry.id"
                        :href="
                            showInternalAppointment.url(entry.id, {
                                query: { from: 'dashboard' },
                            })
                        "
                        :title="entry.name"
                        :status="
                            appointmentStatusLabel(
                                entry.status,
                                entry.has_transfer,
                            )
                        "
                        :compact-status="
                            entry.has_transfer && entry.status !== 'confirmed'
                                ? 'En revisión'
                                : undefined
                        "
                        :subtitle="entry.professional_name ?? undefined"
                        :metadata="
                            section.id === 'assistant-today'
                                ? describeSessionTime(
                                      entry.starts_at,
                                      entry.ends_at,
                                  )
                                : describeShortMoment(entry.starts_at)
                        "
                    >
                        <template #icon>
                            <AppointmentStatusIcon
                                :status="entry.status"
                                icon-only
                            />
                        </template>
                    </MobileTableRow>
                </ul>
            </section>
            <section
                aria-labelledby="assistant-expiring-packages"
                class="grid min-w-0 gap-3 border-t pt-4"
            >
                <h2
                    id="assistant-expiring-packages"
                    class="flex items-center gap-2 text-lg font-semibold"
                >
                    <Receipt class="size-5 text-primary" aria-hidden="true" />
                    Paquetes próximos a vencer
                </h2>
                <Empty
                    v-if="!data.expiringPackages.length"
                    class="border p-4 md:p-5"
                >
                    <EmptyDescription
                        >No hay paquetes próximos a vencer con saldo
                        pendiente.</EmptyDescription
                    >
                </Empty>
                <ul v-else class="grid gap-2">
                    <MobileTableRow
                        v-for="entry in data.expiringPackages"
                        :key="entry.id"
                        :href="patientBilling.url(entry.patientId)"
                        :title="entry.patient"
                        :subtitle="`Vence el ${describeCompactDate(entry.expiresOn)}`"
                        :metadata="`Pendiente · USD ${(entry.remaining / 100).toFixed(2)}`"
                    >
                        <template #icon>
                            <span
                                class="grid size-7 place-items-center rounded-full bg-accent text-primary"
                            >
                                <Receipt class="size-3.5" aria-hidden="true" />
                            </span>
                        </template>
                    </MobileTableRow>
                </ul>
            </section>
        </div>
    </section>
</template>
