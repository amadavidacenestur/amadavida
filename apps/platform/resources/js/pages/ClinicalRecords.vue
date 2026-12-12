<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { createColumnHelper } from '@tanstack/vue-table';
import { CalendarPlus, ClipboardList } from '@lucide/vue';
import ClinicalNoteForm from '@/components/ClinicalNoteForm.vue';
import { Button } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { appointmentLink } from '@/lib/accountDirectory';
import { describeCompactDate, describeCompactMoment } from '@/lib/localDate';
import DataTable from '@/components/DataTable.vue';
import MobileTableRow from '@/components/MobileTableRow.vue';
import type { DataTableFeatures } from '@/components/dataTableFeatures';
import { index, show, storeNote } from '@/routes/clinicalRecords';

type Patient = { id: number; name: string; lastSession: string | null };
defineProps<{ patients: Patient[] }>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'Pacientes', href: index() }] },
});
const column = createColumnHelper<DataTableFeatures, Patient>();
const columns = column.columns([
    column.accessor('name', {
        header: 'Paciente',
        sortFn: 'text',
        enableHiding: false,
    }),
    column.accessor('lastSession', {
        header: 'Última sesión',
        sortFn: 'text',
        cell: ({ getValue }) => {
            const date = getValue();
            return date
                ? describeCompactDate(date.slice(0, 10))
                : 'Sin sesiones';
        },
    }),
    column.display({ id: 'actions', header: 'Acciones', enableHiding: false }),
]);
</script>

<template>
    <Head title="Pacientes" />
    <section class="grid w-full min-w-0 gap-5 p-4 sm:p-6">
        <DataTable
            :data="patients"
            :columns="columns"
            :column-alignments="{ actions: 'right' }"
            :row-href="(row) => show.url(row.id)"
            search-label="Buscar pacientes"
            empty-message="Todavía no tienes pacientes asignados."
        >
            <template #actions="{ row }">
                <div class="flex justify-end gap-1">
                    <ClinicalNoteForm
                        icon-only
                        :patient-name="row.name"
                        :save-url="
                            storeNote.url(row.id, {
                                query: { from: 'patients' },
                            })
                        "
                    />
                    <TooltipProvider>
                        <Tooltip>
                            <TooltipTrigger as-child>
                                <Button as-child size="icon" variant="outline">
                                    <Link
                                        :href="
                                            appointmentLink(row.id, false, {
                                                from: 'patients',
                                            })
                                        "
                                        :aria-label="`Agendar sesión · ${row.name}`"
                                        @click.stop
                                    >
                                        <CalendarPlus aria-hidden="true" />
                                    </Link>
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>Agendar sesión</TooltipContent>
                        </Tooltip>
                    </TooltipProvider>
                </div>
            </template>
            <template #mobile="{ rows }">
                <ul>
                    <MobileTableRow
                        v-for="row in rows"
                        :key="row.id"
                        :title="row.name"
                        :subtitle="
                            row.lastSession
                                ? `Última sesión · ${describeCompactMoment(row.lastSession)}`
                                : 'Sin sesiones'
                        "
                        :href="show.url(row.id)"
                    >
                        <template #icon>
                            <span
                                class="grid size-7 place-items-center rounded-full bg-accent text-primary"
                                ><ClipboardList
                                    class="size-3.5"
                                    aria-hidden="true"
                            /></span>
                        </template>
                    </MobileTableRow>
                </ul>
            </template>
        </DataTable>
    </section>
</template>
