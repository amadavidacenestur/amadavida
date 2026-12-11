<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CalendarDays } from '@lucide/vue';
import { Empty, EmptyDescription } from '@/components/ui/empty';
import { describeCompactMoment } from '@/lib/localDate';
import { showInternalAppointment } from '@/routes/agenda';

defineProps<{
    nextAppointment: {
        id: number;
        startsAt: string;
        professional: string | null;
    } | null;
}>();
</script>

<template>
    <section
        class="grid gap-3 border-t pt-5"
        aria-labelledby="next-appointment-heading"
    >
        <h2 id="next-appointment-heading" class="text-lg font-semibold">
            Próxima cita
        </h2>
        <Link
            v-if="nextAppointment"
            :href="
                showInternalAppointment(nextAppointment.id, {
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
                    :datetime="nextAppointment.startsAt"
                    class="font-medium"
                    >{{ describeCompactMoment(nextAppointment.startsAt) }}</time
                >
                <span
                    v-if="nextAppointment.professional"
                    class="text-muted-foreground"
                    >{{ nextAppointment.professional }}</span
                >
            </span>
        </Link>
        <Empty v-else class="border">
            <EmptyDescription
                >El paciente no tiene próximas citas
                confirmadas.</EmptyDescription
            >
        </Empty>
    </section>
</template>
