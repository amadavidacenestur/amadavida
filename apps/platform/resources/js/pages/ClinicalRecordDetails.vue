<script setup lang="ts">
import { interviewOutcomes, type InterviewOutcome } from '@/types/intake';
import { CalendarPlus, ClipboardList, FilePenLine } from '@lucide/vue';
import { appointmentLink } from '@/lib/accountDirectory';
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { ref } from 'vue';
import PatientNextAppointment from '@/components/PatientNextAppointment.vue';
import PatientReferralAction from '@/components/PatientReferralAction.vue';
import PaymentSheetContent from '@/components/PaymentSheetContent.vue';
import { Sheet } from '@/components/ui/sheet';
import CarePackageSection, {
    type CarePackageSummary,
} from '@/components/CarePackageSection.vue';
import ClinicalNoteForm from '@/components/ClinicalNoteForm.vue';
import ClinicalSectionForm from '@/components/ClinicalSectionForm.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Empty, EmptyDescription } from '@/components/ui/empty';
import { describeCompactDate, describeCompactMoment } from '@/lib/localDate';
import { patient as patientActivities } from '@/routes/therapeuticActivities';
import { showInternalAppointment } from '@/routes/agenda';
import {
    index,
    refer,
    show,
    storeNote,
    update,
} from '@/routes/clinicalRecords';

const props = defineProps<{
    assignedActivityCount: number;
    upcomingAppointments: {
        id: number;
        startsAt: string;
        professional: string | null;
        status: string;
        packagePaid: boolean | null;
    }[];
    carePackages: CarePackageSummary[];
    patient: { id: number; name: string };
    sections: { id: string; title: string; fields: Record<string, string> }[];
    intakeReason: string | null;
    referralOptions: { id: number; name: string }[];
    identification: { label: string; value: string | null }[];
    fields: Record<string, string | null>;
    notes: {
        id: number;
        author: string;
        date: string;
        content: string;
        appointmentId: number | null;
    }[];
    interviews: {
        id: number;
        date: string;
        content: string | null;
        outcome: InterviewOutcome | null;
        canOpenAppointment: boolean;
    }[];
    latestSession: string | null;
    sessions: { id: number; date: string }[];
}>();
setLayoutProps({
    breadcrumbs: [
        { title: 'Pacientes', href: index() },
        { title: props.patient.name, href: show(props.patient.id) },
    ],
});

const editorOpen = ref(false);
const activeSection = ref<(typeof props.sections)[number]>();
const date = (value: string) => describeCompactDate(value.slice(0, 10));

function editSection(section: (typeof props.sections)[number]) {
    activeSection.value = section;
    editorOpen.value = true;
}
</script>

<template>
    <Head title="Ficha clínica" />
    <div class="grid w-full min-w-0 gap-6 p-4 sm:p-6">
        <section class="grid gap-3" aria-labelledby="patient-actions">
            <h2 id="patient-actions" class="sr-only">Acciones del paciente</h2>
            <div class="grid auto-rows-[4.5rem] grid-cols-2 gap-2">
                <Button
                    as-child
                    variant="outline"
                    class="h-full w-full flex-col gap-1 whitespace-normal"
                >
                    <Link
                        :href="
                            appointmentLink(patient.id, false, {
                                from: 'patient',
                            })
                        "
                    >
                        <CalendarPlus aria-hidden="true" /> Agendar siguiente
                        sesión
                    </Link>
                </Button>
                <ClinicalNoteForm
                    :patient-name="patient.name"
                    :save-url="storeNote.url(patient.id)"
                    :sessions="sessions"
                    fill
                />
                <Button
                    as-child
                    variant="outline"
                    class="h-full w-full flex-col gap-1 whitespace-normal"
                >
                    <Link :href="patientActivities(patient.id)">
                        <ClipboardList aria-hidden="true" /> Actividades
                        terapéuticas
                    </Link>
                </Button>
                <PatientReferralAction
                    :url="refer.url(patient.id)"
                    :options="referralOptions"
                />
            </div>
        </section>

        <PatientNextAppointment
            title="Próximas citas"
            :appointments="upcomingAppointments"
        />

        <section
            class="grid gap-4 border-t pt-5"
            aria-labelledby="patient-summary"
        >
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="patient-summary" class="text-lg font-semibold">
                    Resumen del paciente
                </h2>
                <Badge as-child variant="secondary">
                    <Link :href="patientActivities(patient.id)">
                        {{ assignedActivityCount }}
                        {{
                            assignedActivityCount === 1
                                ? 'actividad asignada'
                                : 'actividades asignadas'
                        }}
                    </Link>
                </Badge>
            </div>
            <dl class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                <div>
                    <dt class="text-sm text-muted-foreground">Última sesión</dt>
                    <dd class="text-sm">
                        {{
                            latestSession
                                ? date(latestSession)
                                : 'Sin registrar'
                        }}
                    </dd>
                </div>
                <div>
                    <dt class="text-sm text-muted-foreground">
                        Evaluación psicológica
                    </dt>
                    <dd class="text-sm">
                        {{
                            fields.evaluation_date
                                ? date(fields.evaluation_date)
                                : 'Sin registrar'
                        }}
                    </dd>
                </div>
                <div v-for="entry in identification" :key="entry.label">
                    <dt class="text-sm text-muted-foreground">
                        {{ entry.label }}
                    </dt>
                    <dd class="text-sm wrap-anywhere">
                        {{
                            entry.label === 'Fecha de nacimiento' && entry.value
                                ? date(entry.value)
                                : entry.value || 'Sin registrar'
                        }}
                    </dd>
                </div>
                <div v-if="intakeReason" class="col-span-full">
                    <dt class="text-sm text-muted-foreground">
                        Motivo informado por el solicitante
                    </dt>
                    <dd class="text-sm wrap-anywhere whitespace-pre-wrap">
                        {{ intakeReason }}
                    </dd>
                </div>
                <div v-if="fields.reason" class="col-span-full">
                    <dt class="text-sm text-muted-foreground">
                        Motivo de consulta profesional
                    </dt>
                    <dd class="text-sm wrap-anywhere whitespace-pre-wrap">
                        {{ fields.reason }}
                    </dd>
                </div>
            </dl>
        </section>

        <section
            class="grid gap-3 border-t pt-5"
            aria-labelledby="patient-record"
        >
            <h2 id="patient-record" class="text-lg font-semibold">
                Ficha clínica
            </h2>
            <div class="grid auto-rows-[4.5rem] grid-cols-2 gap-2">
                <Button
                    v-for="section in sections"
                    :key="section.id"
                    type="button"
                    variant="outline"
                    class="h-full w-full flex-col gap-1 whitespace-normal"
                    @click="editSection(section)"
                >
                    <FilePenLine aria-hidden="true" />
                    {{
                        section.id === 'identification'
                            ? 'Fecha de evaluación'
                            : section.title
                    }}
                </Button>
            </div>
        </section>

        <CarePackageSection :patient-id="patient.id" :packages="carePackages" />

        <section
            class="grid gap-3 border-t pt-5"
            aria-labelledby="clinical-notes-heading"
        >
            <h2 id="clinical-notes-heading" class="text-lg font-semibold">
                Evolución
            </h2>
            <Empty v-if="!notes.length && !interviews.length" class="border">
                <EmptyDescription
                    >Todavía no hay notas registradas.</EmptyDescription
                >
            </Empty>
            <ul v-else class="divide-y border-y">
                <li
                    v-for="entry in notes"
                    :key="`note-${entry.id}`"
                    class="grid gap-2 py-4 text-sm"
                >
                    <h3 class="font-semibold">
                        {{ describeCompactDate(entry.date) }}
                    </h3>
                    <p class="text-xs text-muted-foreground">
                        {{ entry.author }}
                    </p>
                    <p class="wrap-anywhere whitespace-pre-wrap">
                        {{ entry.content }}
                    </p>
                    <Link
                        v-if="entry.appointmentId"
                        :href="showInternalAppointment(entry.appointmentId)"
                        class="w-fit text-primary"
                        >Ver cita vinculada</Link
                    >
                </li>
                <li
                    v-for="entry in interviews"
                    :key="`interview-${entry.id}`"
                    class="grid gap-2 py-4 text-sm"
                >
                    <h3 class="font-semibold">
                        Conclusión de la entrevista inicial
                    </h3>
                    <p class="text-xs text-muted-foreground">
                        {{ describeCompactMoment(entry.date) }}
                    </p>
                    <p v-if="entry.outcome">
                        {{ interviewOutcomes[entry.outcome] }}
                    </p>
                    <p
                        v-if="entry.content"
                        class="wrap-anywhere whitespace-pre-wrap"
                    >
                        {{ entry.content }}
                    </p>
                    <Link
                        v-if="entry.canOpenAppointment"
                        :href="showInternalAppointment(entry.id)"
                        class="w-fit text-primary"
                        >Ver entrevista</Link
                    >
                </li>
            </ul>
        </section>
    </div>

    <Sheet v-model:open="editorOpen">
        <PaymentSheetContent
            v-if="activeSection"
            :title="activeSection.title"
            :description="patient.name"
        >
            <ClinicalSectionForm
                :key="activeSection.id"
                :save-url="
                    update.url({
                        patient: patient.id,
                        section: activeSection.id,
                    })
                "
                :intake-reason="intakeReason"
                :section="activeSection"
                :saved-fields="fields"
                hide-heading
                @saved="editorOpen = false"
            />
        </PaymentSheetContent>
    </Sheet>
</template>
