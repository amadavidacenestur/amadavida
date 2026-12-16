<script setup lang="ts">
import { Head, Link, setLayoutProps, useForm } from '@inertiajs/vue3';
import {
    CalendarClock,
    CircleCheck,
    ClipboardCheck,
    ClipboardList,
    Clock3,
    PencilLine,
    ShieldCheck,
} from '@lucide/vue';
import { createColumnHelper } from '@tanstack/vue-table';
import { computed, h, ref, watch, watchEffect } from 'vue';
import DataTable from '@/components/DataTable.vue';
import type { DataTableFeatures } from '@/components/dataTableFeatures';
import MobileTableRow from '@/components/MobileTableRow.vue';
import InputError from '@/components/InputError.vue';
import ActivityAttachmentField from '@/components/ActivityAttachmentField.vue';
import ActivityAttachments from '@/components/ActivityAttachments.vue';
import ActivityRichText from '@/components/ActivityRichText.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { describeCompactDate } from '@/lib/localDate';
import { dashboard } from '@/routes';
import { index as patients, show } from '@/routes/clinicalRecords';
import {
    assign as assignActivities,
    download,
    own,
    review,
    patient as patientActivities,
    update,
} from '@/routes/therapeuticActivities';

import { index as activityCatalog } from '@/routes/therapeuticActivityCatalog';

import type { BreadcrumbItem } from '@/types';

import ClinicalActivitySummary from '@/components/ClinicalActivitySummary.vue';
import { categoryLabel, type ClinicalActivity } from '@/types/clinicalActivity';

type Activity = {
    id: number;
    title: string;
    instructions: string;
    code: string | null;
    scope: 'system' | 'custom' | null;
    category: string | null;
    duration: number | null;
    dueOn: string | null;
    startsOn: string | null;
    canReport: boolean;
    frequency: string | null;
    assignmentNotes: string | null;
    progress: string | null;
    assignedOn: string | null;
    completedOn: string | null;
    reviewedOn: string | null;
    templateVersion: number | null;
    clinical?: ClinicalActivity | null;
    attachments: { id: number; name: string; kind: 'material' | 'progress' }[];
};

const props = defineProps<{
    patient: { id: number; name: string } | null;
    activities: Activity[];
    selectedActivityId: number | null;
}>();

const title = props.patient ? 'Actividades terapéuticas' : 'Mis actividades';
const selected = computed(() =>
    props.activities.find((entry) => entry.id === props.selectedActivityId),
);
const activityAttachments = computed(() => {
    const activity = selected.value;
    return activity
        ? activity.attachments.map((file) => ({
              name: file.name,
              description:
                  file.kind === 'material'
                      ? 'Material de la actividad'
                      : 'Adjunto del avance',
              href: download.url({ activity: activity.id, file: file.id }),
          }))
        : [];
});
const confirmingReview = ref(false);
const reviewForm = useForm({});
const report = useForm({
    progress_note: '',
    completed: false,
    attachments: [] as File[],
});

const statuses = {
    reviewed: {
        label: 'Revisada',
        icon: ClipboardCheck,
        tone: 'bg-emerald-50 text-emerald-800',
    },
    complete: {
        label: 'Completada',
        icon: CircleCheck,
        tone: 'bg-emerald-50 text-emerald-800',
    },
    in_progress: {
        label: 'En curso',
        icon: PencilLine,
        tone: 'bg-blue-50 text-blue-800',
    },
    scheduled: {
        label: 'Programada',
        icon: CalendarClock,
        tone: 'bg-violet-50 text-violet-900',
    },
    pending: {
        label: 'Pendiente',
        icon: ClipboardList,
        tone: 'bg-amber-50 text-amber-800',
    },
};
function statusKey(activity: Activity): keyof typeof statuses {
    if (activity.reviewedOn) return 'reviewed';
    if (activity.completedOn) return 'complete';
    if (!activity.canReport) return 'scheduled';
    return activity.progress ? 'in_progress' : 'pending';
}
function activityStatus(activity: Activity) {
    return statuses[statusKey(activity)];
}

function activityHref(activity: Activity) {
    const options = { query: { activity: activity.id } };
    return props.patient
        ? patientActivities.url(props.patient.id, options)
        : own.url(options);
}

const column = createColumnHelper<DataTableFeatures, Activity>();
const columns = column.columns([
    column.accessor('title', {
        header: 'Actividad',
        sortFn: 'text',
        enableHiding: false,
        cell: ({ row }) =>
            h('div', { class: 'grid gap-1 whitespace-normal' }, [
                h('span', { class: 'font-semibold' }, row.original.title),
                row.original.code
                    ? h(
                          'span',
                          { class: 'font-mono text-xs text-muted-foreground' },
                          row.original.code,
                      )
                    : null,
                row.original.scope === 'system'
                    ? h(Badge, { variant: 'outline' }, () => [
                          h(ShieldCheck, { 'aria-hidden': true }),
                          'Estándar',
                      ])
                    : row.original.scope === 'custom' && props.patient
                      ? h(Badge, { variant: 'secondary' }, () => 'Propia')
                      : null,
            ]),
    }),
    column.accessor('category', {
        header: 'Categoría',
        cell: ({ row }) =>
            row.original.category
                ? h(
                      Badge,
                      {
                          variant: 'outline',
                          class: 'bg-secondary text-secondary-foreground',
                      },
                      () => categoryLabel(row.original.category),
                  )
                : '—',
    }),
    column.accessor('duration', {
        header: 'Duración y frecuencia',
        cell: ({ row }) =>
            h('div', { class: 'grid gap-1 whitespace-normal' }, [
                row.original.duration
                    ? h(
                          'span',
                          {
                              class: 'flex items-center gap-1 text-xs text-muted-foreground',
                          },
                          [
                              h(Clock3, {
                                  'aria-hidden': true,
                                  class: 'size-3.5',
                              }),
                              `${row.original.duration} min`,
                          ],
                      )
                    : null,
                row.original.frequency
                    ? h('span', { class: 'text-xs' }, row.original.frequency)
                    : null,
            ]),
    }),
    column.accessor('assignedOn', {
        header: 'Asignación',
        cell: ({ row }) =>
            row.original.assignedOn
                ? describeCompactDate(row.original.assignedOn)
                : '—',
    }),
    column.accessor('dueOn', {
        header: 'Fecha límite',
        cell: ({ row }) =>
            row.original.dueOn ? describeCompactDate(row.original.dueOn) : '—',
    }),
    column.accessor('completedOn', {
        header: 'Finalización',
        cell: ({ row }) =>
            row.original.completedOn
                ? describeCompactDate(row.original.completedOn)
                : '—',
    }),
    column.accessor(statusKey, {
        id: 'status',
        header: 'Estado',
        filterFn: 'equalsString',
        cell: ({ row }) => {
            const status = activityStatus(row.original);
            return h(Badge, { variant: 'outline', class: status.tone }, () => [
                h(status.icon, { 'aria-hidden': true }),
                status.label,
            ]);
        },
    }),
]);

function confirmReview() {
    if (!props.patient || !selected.value) return;
    reviewForm.patch(
        review.url({ patient: props.patient.id, activity: selected.value.id }),
        {
            preserveScroll: true,
            onSuccess: () => {
                confirmingReview.value = false;
            },
        },
    );
}

const heading = computed(() => selected.value?.title ?? title);
const listHref = computed(() =>
    props.patient ? patientActivities(props.patient.id) : own(),
);
const assignmentHref = computed(() =>
    props.patient ? assignActivities(props.patient.id) : null,
);
const batchHref = computed(() =>
    props.patient
        ? assignActivities(props.patient.id, { query: { batch: 1 } })
        : null,
);
const statusOptions = Object.entries(statuses).map(([value, entry]) => ({
    value,
    label: entry.label,
}));

watchEffect(() => {
    const breadcrumbs: BreadcrumbItem[] = props.patient
        ? [
              { title: 'Pacientes', href: patients() },
              { title: props.patient.name, href: show(props.patient.id) },
          ]
        : [{ title: 'Panel', href: dashboard() }];
    breadcrumbs.push({ title, href: listHref.value });
    if (selected.value)
        breadcrumbs.push({
            title: heading.value,
            href: activityHref(selected.value),
        });
    setLayoutProps({
        breadcrumbs,
        actionLink:
            !selected.value && assignmentHref.value
                ? { title: 'Asignar actividad', href: assignmentHref.value }
                : null,
    });
});

watch(
    selected,
    (activity) => {
        confirmingReview.value = false;
        report.resetAndClearErrors();
        report.progress_note = activity?.progress ?? '';
    },
    { immediate: true },
);

function saveProgress(completed: boolean) {
    if (!selected.value) return;
    report.completed = completed;
    report
        .transform((values) => ({ ...values, _method: 'PATCH' }))
        .post(update.url(selected.value.id), {
            forceFormData: true,
            preserveScroll: true,
        });
}
</script>

<template>
    <Head :title="heading" />
    <section v-if="!selected" class="grid w-full min-w-0 gap-4 p-4 sm:p-6">
        <h1 class="sr-only">{{ title }}</h1>
        <div v-if="patient" class="grid gap-2 sm:flex sm:justify-end">
            <Button
                v-if="batchHref"
                as-child
                variant="outline"
                class="min-h-11 w-full sm:w-fit"
            >
                <Link :href="batchHref">Asignar por lote</Link>
            </Button>
            <Button as-child variant="outline" class="min-h-11 w-full sm:w-fit">
                <Link :href="activityCatalog()">Ver catálogo</Link>
            </Button>
        </div>
        <DataTable
            :data="activities"
            :columns="columns"
            :row-href="activityHref"
            :filters="[
                {
                    id: 'status',
                    label: 'Estado',
                    mobileChips: true,
                    options: statusOptions,
                },
            ]"
            search-label="Buscar actividades"
            empty-message="Todavía no hay actividades asignadas."
        >
            <template #mobile="{ rows }">
                <ul class="grid gap-2">
                    <MobileTableRow
                        v-for="activity in rows"
                        :key="activity.id"
                        :href="activityHref(activity)"
                        :title="activity.title"
                        :status="activityStatus(activity).label"
                        :status-class="activityStatus(activity).tone"
                        :subtitle="
                            activity.category
                                ? categoryLabel(activity.category)
                                : activity.assignedOn
                                  ? `Asignada · ${describeCompactDate(activity.assignedOn)}`
                                  : undefined
                        "
                        :metadata="
                            activity.completedOn
                                ? `Completada · ${describeCompactDate(activity.completedOn)}`
                                : activity.dueOn
                                  ? `Entrega · ${describeCompactDate(activity.dueOn)}`
                                  : undefined
                        "
                    >
                        <template #icon>
                            <span
                                class="grid size-7 place-items-center rounded-full"
                                :class="activityStatus(activity).tone"
                            >
                                <component
                                    :is="activityStatus(activity).icon"
                                    class="size-3.5"
                                    aria-hidden="true"
                                />
                            </span>
                        </template>
                    </MobileTableRow>
                </ul>
            </template>
        </DataTable>
    </section>

    <section
        v-else-if="selected"
        class="mx-auto grid w-full max-w-3xl gap-4 p-4 sm:p-6"
    >
        <div class="grid gap-1">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-xl font-semibold">{{ selected.title }}</h1>
                <Badge v-if="selected.templateVersion" variant="secondary"
                    >Versión {{ selected.templateVersion }}</Badge
                >
            </div>
            <p v-if="selected.startsOn" class="text-sm text-muted-foreground">
                Inicio · {{ describeCompactDate(selected.startsOn) }}
            </p>
            <p v-if="selected.frequency" class="text-sm text-muted-foreground">
                Frecuencia · {{ selected.frequency }}
            </p>
            <p v-if="selected.dueOn" class="text-sm text-muted-foreground">
                Entrega · {{ describeCompactDate(selected.dueOn) }}
            </p>
        </div>
        <ActivityRichText
            :model-value="selected.instructions"
            label="Instrucciones"
            readonly
        />
        <section v-if="selected.assignmentNotes" class="grid gap-1 text-sm">
            <h2 class="font-medium">Indicaciones para el paciente</h2>
            <p class="whitespace-pre-wrap">{{ selected.assignmentNotes }}</p>
        </section>
        <ActivityAttachments :entries="activityAttachments" />
        <ClinicalActivitySummary
            v-if="patient && selected.clinical"
            :activity="selected.clinical"
        />
        <form
            v-if="!patient && selected.canReport"
            novalidate
            class="grid gap-3"
            @submit.prevent="saveProgress(false)"
        >
            <Label for="activity-progress">Mi avance (opcional)</Label>
            <Textarea
                id="activity-progress"
                v-model="report.progress_note"
                rows="5"
            />
            <InputError :message="report.errors.progress_note" />
            <ActivityAttachmentField
                id="activity-progress-attachment"
                v-model="report.attachments"
                label="Adjuntar archivos al avance (opcional)"
                :errors="report.errors"
                :busy="report.processing"
            />

            <div class="grid gap-2 sm:grid-cols-2">
                <Button
                    type="submit"
                    variant="outline"
                    class="min-h-11"
                    :disabled="report.processing"
                    >Guardar avance</Button
                >
                <Button
                    type="button"
                    class="min-h-11"
                    :disabled="report.processing"
                    @click="saveProgress(true)"
                    >Marcar como completada</Button
                >
            </div>
        </form>
        <p
            v-else-if="!patient && !selected.completedOn"
            class="text-sm text-muted-foreground"
        >
            Podrás registrar tu avance desde la fecha de inicio.
        </p>
        <div v-else class="grid gap-1 border-t pt-3 text-sm">
            <p v-if="selected.completedOn" class="text-muted-foreground">
                Completada el
                {{ describeCompactDate(selected.completedOn) }}
            </p>
            <h3 class="font-medium">Avance del paciente</h3>
            <p class="wrap-anywhere whitespace-pre-wrap">
                {{ selected.progress || 'Sin avance registrado.' }}
            </p>
        </div>
        <p v-if="selected.reviewedOn" class="text-sm text-muted-foreground">
            Revisada el {{ describeCompactDate(selected.reviewedOn) }}
        </p>
        <div v-else-if="patient && selected.completedOn" class="grid gap-2">
            <Button
                v-if="!confirmingReview"
                class="min-h-11"
                @click="confirmingReview = true"
            >
                <ClipboardCheck aria-hidden="true" /> Marcar como revisada
            </Button>
            <template v-else>
                <p class="text-sm font-medium">
                    ¿Confirmas que revisaste esta actividad?
                </p>
                <div class="grid grid-cols-2 gap-2">
                    <Button
                        variant="outline"
                        :disabled="reviewForm.processing"
                        @click="confirmingReview = false"
                        >Volver</Button
                    >
                    <Button
                        :disabled="reviewForm.processing"
                        @click="confirmReview"
                        >Confirmar revisión</Button
                    >
                </div>
            </template>
        </div>
    </section>
</template>
