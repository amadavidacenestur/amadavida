<script setup lang="ts">
import CarePackageBalanceItem from '@/components/CarePackageBalanceItem.vue';
import { Empty, EmptyDescription } from '@/components/ui/empty';
import { Link } from '@inertiajs/vue3';
import { describeCompactMoment } from '@/lib/localDate';
import { showAppointment, showInternalAppointment } from '@/routes/agenda';
import type { PatientAccountBalance } from '@/types/appointments';

defineProps<{ balance: PatientAccountBalance; internal?: boolean }>();
</script>

<template>
    <section class="grid gap-3 border-t pt-4" aria-label="Saldos pendientes">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="text-lg font-semibold">Saldo total</h2>
            <p class="text-sm font-semibold tabular-nums">
                USD {{ balance.total }}
            </p>
        </div>
        <Empty
            v-if="!balance.packages.length && !balance.sessions.length"
            class="border"
            ><EmptyDescription
                >No hay paquetes ni sesiones pendientes de
                pago.</EmptyDescription
            ></Empty
        >
        <CarePackageBalanceItem
            v-for="carePackage in balance.packages"
            :key="carePackage.id"
            :care-package="carePackage"
            :internal="internal"
        />
        <ul v-if="balance.sessions.length" class="divide-y">
            <li v-for="session in balance.sessions" :key="session.id">
                <Link
                    :href="
                        (internal ? showInternalAppointment : showAppointment)(
                            session.id,
                            { query: { from: 'patient-billing' } },
                        )
                    "
                    class="flex min-h-11 flex-wrap items-center justify-between gap-2 py-2 text-sm"
                >
                    <span>{{ describeCompactMoment(session.date) }}</span>
                    <span class="font-medium tabular-nums"
                        >USD {{ session.amount }}</span
                    >
                </Link>
            </li>
        </ul>
    </section>
</template>
