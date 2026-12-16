<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { computed, ref, watchEffect } from 'vue';
import ActivityBatchAssignment from '@/components/ActivityBatchAssignment.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { index, show } from '@/routes/clinicalRecords';
import type {
    ActivityProtocol,
    AssignmentTemplate,
} from '@/types/clinicalActivity';

const props = defineProps<{
    patient: { id: number; name: string } | null;
    patients: { id: number; name: string }[];
    assignmentTemplateId: number | null;
    initialSelection: number[];
    initialMode: 'individual' | 'selection';
    returnUrl: string;
    templates: AssignmentTemplate[];
    protocols: ActivityProtocol[];
}>();

const selectedPatient = ref('');
const patientId = computed(
    () =>
        props.patient?.id ??
        (selectedPatient.value ? Number(selectedPatient.value) : null),
);
const initialSelection = computed(() =>
    props.initialSelection.length
        ? props.initialSelection
        : props.assignmentTemplateId === null
          ? []
          : [props.assignmentTemplateId],
);
const title = 'Asignar actividades';
watchEffect(() => {
    const trail = props.patient
        ? [
              { title: 'Pacientes', href: index() },
              { title: props.patient.name, href: show(props.patient.id) },
              { title: 'Actividades terapéuticas', href: props.returnUrl },
          ]
        : [{ title: 'Catálogo de actividades', href: props.returnUrl }];
    setLayoutProps({
        breadcrumbs: [...trail, { title, href: '' }],
        actionLink: null,
    });
});
</script>

<template>
    <Head :title="title" />
    <section class="grid w-full min-w-0 gap-6 p-4 sm:p-6">
        <h1 class="sr-only">{{ title }}</h1>
        <ActivityBatchAssignment
            :patient-id="patientId"
            :templates="templates"
            :protocols="protocols"
            :initial-selection="initialSelection"
            :initial-mode="initialMode"
            :initial-template-id="assignmentTemplateId"
        >
            <div v-if="!patient" class="grid gap-2">
                <Label for="assignment-patient">Paciente</Label>
                <Select v-model="selectedPatient">
                    <SelectTrigger id="assignment-patient" class="w-full"
                        ><SelectValue placeholder="Selecciona un paciente"
                    /></SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            v-for="entry in patients"
                            :key="entry.id"
                            :value="String(entry.id)"
                            >{{ entry.name }}</SelectItem
                        >
                    </SelectContent>
                </Select>
                <p
                    v-if="!patients.length"
                    class="text-sm text-muted-foreground"
                >
                    No tienes pacientes asignados.
                </p>
            </div>
            <template #cancel>
                <Button
                    as-child
                    variant="outline"
                    class="min-h-11 w-full sm:w-auto"
                >
                    <Link :href="returnUrl">Volver</Link>
                </Button>
            </template>
        </ActivityBatchAssignment>
    </section>
</template>
