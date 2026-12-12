<script setup lang="ts">
import { Head, setLayoutProps, useForm } from '@inertiajs/vue3';
import { ClipboardCheck, ClipboardList } from '@lucide/vue';
import { createColumnHelper } from '@tanstack/vue-table';
import { computed, h, ref, watch } from 'vue';
import DataTable from '@/components/DataTable.vue';
import type { DataTableFeatures } from '@/components/dataTableFeatures';
import MobileTableRow from '@/components/MobileTableRow.vue';
import DateFilterPicker from '@/components/DateFilterPicker.vue';
import InputError from '@/components/InputError.vue';
import PaymentSheetContent from '@/components/PaymentSheetContent.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Sheet } from '@/components/ui/sheet';
import { describeCompactDate } from '@/lib/localDate';
import { dashboard } from '@/routes';
import { index as patients, show } from '@/routes/clinicalRecords';
import {
    download,
    own,
    review,
    patient as patientActivities,
    store,
    update,
} from '@/routes/therapeuticActivities';

type Activity = {
    id: number;
    title: string;
    instructions: string;
    dueOn: string | null;
    progress: string | null;
    assignedOn: string | null;
    completedOn: string | null;
    reviewedOn: string | null;
    attachments: { id: number; name: string; kind: 'material' | 'progress' }[];
};

const props = defineProps<{
    patient: { id: number; name: string } | null;
    activities: Activity[];
    selectedActivityId: number | null;
    templates: {
        id: number;
        title: string;
        instructions: string;
        fileCount: number;
    }[];
}>();

const title = props.patient ? 'Actividades terapéuticas' : 'Mis actividades';
const assigning = ref(false);
const selectedId = ref<number | null>(null);
const selected = computed(() =>
    props.activities.find((entry) => entry.id === selectedId.value),
);
const confirmingReview = ref(false);
const reviewForm = useForm({});
const detailOpen = ref(false);
const assignment = useForm({
    title: '',
    instructions: '',
    due_on: '',
    template_id: '',
    save_template: false,
    attachments: [] as File[],
});
const template = computed(() =>
    props.templates.find((item) => String(item.id) === assignment.template_id),
);
const acceptedAttachments = '.pdf,.jpg,.jpeg,.png,.webp,.docx,.xlsx,.txt';

function filesFrom(event: Event): File[] {
    return event.target instanceof HTMLInputElement
        ? Array.from(event.target.files ?? [])
        : [];
}
const report = useForm({
    progress_note: '',
    completed: false,
    attachments: [] as File[],
});

function activityStatus(activity: Activity) {
    if (activity.reviewedOn) return 'Revisada';
    if (activity.completedOn) return 'Completada';
    return activity.progress ? 'En curso' : 'Pendiente';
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
    column.accessor(activityStatus, {
        id: 'status',
        header: 'Estado',
        cell: ({ row }) =>
            h(Badge, { variant: 'outline' }, () =>
                activityStatus(row.original),
            ),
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

setLayoutProps({
    breadcrumbs: props.patient
        ? [
              { title: 'Pacientes', href: patients() },
              { title: props.patient.name, href: show(props.patient.id) },
              { title, href: patientActivities(props.patient.id) },
          ]
        : [
              { title: 'Panel', href: dashboard() },
              { title, href: own() },
          ],
});

function assign() {
    if (!props.patient) return;
    assignment.post(store.url(props.patient.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            assignment.resetAndClearErrors();
            assigning.value = false;
        },
    });
}

function openDetail(activity: Activity) {
    selectedId.value = activity.id;
    confirmingReview.value = false;
    report.resetAndClearErrors();
    report.progress_note = activity.progress ?? '';
    detailOpen.value = true;
}

watch(
    [() => props.selectedActivityId, () => props.activities],
    ([id]) => {
        const activity = props.activities.find((entry) => entry.id === id);
        if (activity) openDetail(activity);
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
            onSuccess: () => {
                detailOpen.value = false;
            },
        });
}
</script>

<template>
    <Head :title="title" />
    <section class="grid w-full min-w-0 gap-4 p-4 sm:p-6">
        <div class="grid gap-2 sm:flex sm:items-center sm:justify-between">
            <h1 class="text-xl font-semibold">{{ title }}</h1>
            <Button
                v-if="patient"
                class="min-h-11 w-full sm:w-fit"
                @click="assigning = true"
                >Asignar actividad</Button
            >
        </div>
        <DataTable
            :data="activities"
            :columns="columns"
            :row-href="activityHref"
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
                        :status="activityStatus(activity)"
                        :subtitle="
                            activity.assignedOn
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
                                class="grid size-7 place-items-center rounded-full bg-accent text-primary"
                            >
                                <component
                                    :is="
                                        activity.completedOn
                                            ? ClipboardCheck
                                            : ClipboardList
                                    "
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

    <Sheet v-model:open="assigning">
        <PaymentSheetContent
            title="Asignar actividad"
            :description="patient?.name ?? ''"
        >
            <form novalidate class="grid gap-4" @submit.prevent="assign">
                <div v-if="templates.length" class="grid gap-2">
                    <Label for="activity-template">Plantilla</Label>
                    <Select
                        :model-value="assignment.template_id || 'new'"
                        @update:model-value="
                            assignment.template_id =
                                $event === 'new' ? '' : String($event)
                        "
                    >
                        <SelectTrigger id="activity-template" class="w-full"
                            ><SelectValue
                        /></SelectTrigger>
                        <SelectContent>
                            <SelectItem value="new"
                                >Crear actividad nueva</SelectItem
                            >
                            <SelectItem
                                v-for="item in templates"
                                :key="item.id"
                                :value="String(item.id)"
                                >{{ item.title }}</SelectItem
                            >
                        </SelectContent>
                    </Select>
                    <InputError :message="assignment.errors.template_id" />
                </div>
                <div v-if="template" class="grid gap-2 border-y py-3 text-sm">
                    <p class="wrap-anywhere whitespace-pre-wrap">
                        {{ template.instructions }}
                    </p>
                    <p v-if="template.fileCount" class="text-muted-foreground">
                        Incluye {{ template.fileCount }}
                        {{ template.fileCount === 1 ? 'archivo' : 'archivos' }}
                        de la plantilla.
                    </p>
                </div>
                <template v-else>
                    <div class="grid gap-2">
                        <Label for="activity-title">Título</Label>
                        <Input id="activity-title" v-model="assignment.title" />
                        <InputError :message="assignment.errors.title" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="activity-instructions">Instrucciones</Label>
                        <textarea
                            id="activity-instructions"
                            v-model="assignment.instructions"
                            rows="5"
                            class="rounded-md border border-input bg-background p-3 text-sm"
                        />
                        <InputError :message="assignment.errors.instructions" />
                    </div>
                    <label class="flex items-center gap-2 text-sm">
                        <input
                            v-model="assignment.save_template"
                            type="checkbox"
                            class="size-4 accent-primary"
                        />
                        Guardar como plantilla reutilizable
                    </label>
                </template>
                <div class="grid gap-2">
                    <Label for="activity-attachment"
                        >Material adjunto (opcional)</Label
                    >
                    <Input
                        id="activity-attachment"
                        type="file"
                        multiple
                        :accept="acceptedAttachments"
                        @change="assignment.attachments = filesFrom($event)"
                    />
                    <p class="text-xs text-muted-foreground">
                        Hasta 5 archivos de 5 MB cada uno. PDF, imágenes, DOCX,
                        XLSX o TXT.
                    </p>
                    <InputError :message="assignment.errors.attachments" />
                    <InputError
                        v-for="(_, index) in assignment.attachments"
                        :key="index"
                        :message="assignment.errors[`attachments.${index}`]"
                    />
                </div>
                <div class="grid gap-2">
                    <Label for="activity-due-on"
                        >Fecha de entrega (opcional)</Label
                    >
                    <DateFilterPicker
                        v-model="assignment.due_on"
                        label="Fecha de entrega"
                        trigger-id="activity-due-on"
                        :show-label="false"
                        trigger-class="md:w-full"
                    />
                    <InputError :message="assignment.errors.due_on" />
                </div>
                <Button
                    type="submit"
                    class="min-h-11"
                    :disabled="assignment.processing"
                    >Asignar actividad</Button
                >
            </form>
        </PaymentSheetContent>
    </Sheet>

    <Sheet v-model:open="detailOpen">
        <PaymentSheetContent
            v-if="selected"
            :title="selected.title"
            :description="
                selected.dueOn
                    ? `Entrega · ${describeCompactDate(selected.dueOn)}`
                    : 'Actividad terapéutica'
            "
        >
            <p class="text-sm wrap-anywhere whitespace-pre-wrap">
                {{ selected.instructions }}
            </p>
            <ul v-if="selected.attachments.length" class="grid gap-2 text-sm">
                <li v-for="file in selected.attachments" :key="file.id">
                    <a
                        :href="
                            download.url({
                                activity: selected.id,
                                file: file.id,
                            })
                        "
                        class="grid gap-1 rounded-md border p-3 hover:bg-muted"
                    >
                        <span class="text-xs text-muted-foreground">{{
                            file.kind === 'material'
                                ? 'Material de la actividad'
                                : 'Adjunto del avance'
                        }}</span>
                        <span class="font-medium wrap-anywhere">{{
                            file.name
                        }}</span>
                    </a>
                </li>
            </ul>
            <form
                v-if="!patient && !selected.completedOn"
                novalidate
                class="grid gap-3"
                @submit.prevent="saveProgress(false)"
            >
                <Label for="activity-progress">Mi avance (opcional)</Label>
                <textarea
                    id="activity-progress"
                    v-model="report.progress_note"
                    rows="5"
                    class="rounded-md border border-input bg-background p-3 text-sm"
                />
                <InputError :message="report.errors.progress_note" />
                <Label for="activity-progress-attachment"
                    >Adjuntar archivos al avance (opcional)</Label
                >
                <Input
                    id="activity-progress-attachment"
                    type="file"
                    multiple
                    :accept="acceptedAttachments"
                    @change="report.attachments = filesFrom($event)"
                />
                <p class="text-xs text-muted-foreground">
                    Hasta 5 archivos de 5 MB cada uno. PDF, imágenes, DOCX, XLSX
                    o TXT.
                </p>
                <InputError :message="report.errors.attachments" />
                <InputError
                    v-for="(_, index) in report.attachments"
                    :key="index"
                    :message="report.errors[`attachments.${index}`]"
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
        </PaymentSheetContent>
    </Sheet>
</template>
