<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CalendarDays } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { appointmentStatusLabel } from '@/types/appointments';
import { Empty, EmptyDescription } from '@/components/ui/empty';
import { describeCompactMoment } from '@/lib/localDate';
import { showInternalAppointment } from '@/routes/agenda';

defineProps<{
    title?: string;
    appointments: {
        id: number;
        startsAt: string;
        professional: string | null;
        status: string;
        packagePaid: boolean | null;
    }[];
}>();
</script>

<template>
    <section
        class="grid gap-3 border-t pt-5"
        aria-labelledby="next-appointment-heading"
    >
        <h2 id="next-appointment-heading" class="text-lg font-semibold">
            {{ title ?? 'Próxima cita' }}
        </h2>
        <ul v-if="appointments.length" class="grid gap-2">
            <li v-for="appointment in appointments" :key="appointment.id">
                <Link
                    :href="
                        showInternalAppointment(appointment.id, {
                            query: { from: 'patient-profile' },
                        })
                    "
                    class="flex items-start gap-3 rounded-md border p-3 text-sm hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring"
                >
                    <CalendarDays
                        class="mt-0.5 size-4 shrink-0 text-primary"
                        aria-hidden="true"
                    />
                    <span class="grid gap-1">
                        <time
                            :datetime="appointment.startsAt"
                            class="font-medium"
                            >{{
                                describeCompactMoment(appointment.startsAt)
                            }}</time
                        >
                        <span
                            v-if="appointment.professional"
                            class="text-muted-foreground"
                            >{{ appointment.professional }}</span
                        >
                    </span>
                    <span class="ml-auto flex flex-wrap justify-end gap-1">
                        <Badge variant="outline">{{
                            appointmentStatusLabel(appointment.status)
                        }}</Badge>
                        <Badge
                            v-if="appointment.packagePaid !== null"
                            :variant="
                                appointment.packagePaid
                                    ? 'default'
                                    : 'secondary'
                            "
                        >
                            {{
                                appointment.packagePaid
                                    ? 'Paquete pagado'
                                    : 'Paquete asignado'
                            }}
                        </Badge>
                    </span>
                </Link>
            </li>
        </ul>
        <Empty v-else class="border">
            <EmptyDescription
                >El paciente no tiene próximas citas.</EmptyDescription
            >
        </Empty>
    </section>
</template>
