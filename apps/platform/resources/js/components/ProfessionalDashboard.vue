<script setup lang="ts">
import { Empty, EmptyDescription } from '@/components/ui/empty';
import { Link } from '@inertiajs/vue3';
import {
    CalendarDays,
    ClipboardCheck,
    ClipboardList,
    Clock3,
} from '@lucide/vue';
import { computed } from 'vue';
import MobileTableRow from '@/components/MobileTableRow.vue';
import AppointmentStatusIcon from '@/components/AppointmentStatusIcon.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { describeShortMoment } from '@/lib/localDate';
import {
    availability,
    calendar,
    showInternalAppointment,
} from '@/routes/agenda';
import {
    describeSessionTime,
    professionalAppointmentStatus,
    type ProfessionalDashboardData,
} from '@/types/appointments';

import { patient as patientActivities } from '@/routes/therapeuticActivities';

const props = defineProps<{ data: ProfessionalDashboardData }>();
const sections = computed(() => [
    {
        id: 'today',
        title: 'Agenda de hoy',
        entries: props.data.today,
        empty: 'No tienes citas para hoy.',
    },
    {
        id: 'to-conclude',
        title: 'Entrevistas por concluir',
        entries: props.data.toConclude,
        empty: 'No tienes entrevistas pendientes de conclusión.',
    },
    {
        id: 'upcoming',
        title: 'Próximas citas confirmadas',
        entries: props.data.upcoming,
        empty: 'No tienes citas confirmadas para los próximos días.',
    },
]);
</script>

<template>
    <section class="mx-auto grid w-full max-w-6xl gap-6 p-4 sm:p-8">
        <h1 class="sr-only">Panel profesional</h1>

        <Alert v-if="!data.availabilityConfigured" class="bg-muted">
            <Clock3 aria-hidden="true" />
            <AlertTitle>Configura tu disponibilidad</AlertTitle>
            <AlertDescription class="grid gap-3">
                <p>
                    Define tus horarios de atención para registrar citas y
                    recibir reservas.
                </p>
                <Button
                    as-child
                    variant="outline"
                    class="min-h-11 w-full sm:w-fit"
                >
                    <Link :href="availability()"
                        >Configurar disponibilidad</Link
                    >
                </Button>
            </AlertDescription>
        </Alert>

        <div
            class="grid gap-y-6 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)] lg:items-start lg:gap-x-8"
        >
            <section
                v-for="section in sections"
                :key="section.id"
                :aria-labelledby="`professional-${section.id}`"
                class="grid min-w-0 content-start gap-3 border-t pt-4"
                :class="{ 'lg:row-span-2': section.id === 'today' }"
            >
                <div class="flex items-center gap-2">
                    <component
                        :is="
                            section.id === 'to-conclude'
                                ? ClipboardList
                                : CalendarDays
                        "
                        class="size-5 shrink-0 text-primary"
                        aria-hidden="true"
                    />
                    <h2
                        :id="`professional-${section.id}`"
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
                        v-for="entry in section.entries"
                        :key="entry.id"
                        :href="
                            showInternalAppointment.url(entry.id, {
                                query: { from: 'dashboard' },
                            })
                        "
                        :title="entry.name"
                        :status="
                            section.id === 'to-conclude'
                                ? 'Por concluir'
                                : professionalAppointmentStatus(entry.status)
                        "
                        :subtitle="
                            entry.is_initial_interview
                                ? 'Entrevista inicial'
                                : undefined
                        "
                        :metadata="
                            section.id === 'today'
                                ? describeSessionTime(
                                      entry.starts_at,
                                      entry.ends_at,
                                  )
                                : describeShortMoment(entry.starts_at)
                        "
                        :trailing="
                            section.id === 'to-conclude'
                                ? 'Registrar conclusión'
                                : undefined
                        "
                    >
                        <template #icon>
                            <span
                                v-if="section.id === 'to-conclude'"
                                class="grid size-7 place-items-center rounded-full bg-accent text-primary"
                            >
                                <ClipboardList
                                    class="size-3.5"
                                    aria-hidden="true"
                                />
                            </span>
                            <AppointmentStatusIcon
                                v-else
                                :status="entry.status"
                                operational
                                icon-only
                            />
                        </template>
                    </MobileTableRow>
                </ul>
            </section>
            <section
                aria-labelledby="professional-completed-activities"
                class="grid min-w-0 gap-3 border-t pt-4"
            >
                <h2
                    id="professional-completed-activities"
                    class="flex items-center gap-2 text-lg font-semibold"
                >
                    <ClipboardCheck
                        class="size-5 text-primary"
                        aria-hidden="true"
                    />
                    Pacientes con actividades completadas
                </h2>
                <Empty
                    v-if="!data.completedActivities.length"
                    class="border p-4 md:p-5"
                >
                    <EmptyDescription
                        >Tus pacientes todavía no han completado
                        actividades.</EmptyDescription
                    >
                </Empty>
                <ul v-else class="grid gap-2">
                    <MobileTableRow
                        v-for="entry in data.completedActivities"
                        :key="entry.patientId"
                        :href="patientActivities.url(entry.patientId)"
                        :title="entry.name"
                        :status="entry.pending ? 'Por revisar' : 'Al día'"
                        :status-class="
                            entry.pending ? 'bg-accent text-primary' : undefined
                        "
                        :subtitle="`${entry.completed} ${entry.completed === 1 ? 'completada' : 'completadas'} · ${entry.pending} por revisar`"
                    >
                        <template #icon>
                            <span
                                class="grid size-7 place-items-center rounded-full bg-accent text-primary"
                            >
                                <ClipboardCheck
                                    class="size-3.5"
                                    aria-hidden="true"
                                />
                            </span>
                        </template>
                    </MobileTableRow>
                </ul>
            </section>
        </div>
    </section>
</template>
