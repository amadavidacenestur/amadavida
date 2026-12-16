<script setup lang="ts">
import { Plus, Trash2 } from '@lucide/vue';
import ActivityRichText from '@/components/ActivityRichText.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import {
    categoryLabels,
    type ClinicalActivityFields,
} from '@/types/clinicalActivity';

defineProps<{
    errors: Record<string, string | undefined>;
    lockedArea?: boolean;
}>();
const activity = defineModel<ClinicalActivityFields>({ required: true });

const classification = [
    {
        key: 'area',
        label: 'Área',
        options: {
            psicologia: 'Psicología',
            psicorehabilitacion: 'Psicorrehabilitación',
        },
    },
    { key: 'category_slug', label: 'Categoría', options: categoryLabels },
    {
        key: 'evaluation_type',
        label: 'Tipo de evaluación',
        options: {
            boolean_status: 'Cumplido o pendiente',
            likert_5: 'Escala de 1 a 5',
            percentage: 'Porcentaje',
        },
    },
] as const;
const checkFields = [
    {
        key: 'modalities',
        label: 'Modalidades',
        options: {
            individual: 'Individual',
            grupal: 'Grupal',
            familiar: 'Familiar',
            tarea_casa: 'Tarea en casa',
        },
    },
    {
        key: 'age_groups',
        label: 'Grupos de edad',
        options: {
            ninos: 'Niñas y niños',
            adolescentes: 'Adolescentes',
            adultos: 'Adultos',
            adulto_mayor: 'Adultos mayores',
        },
    },
] as const;
const clinicalFields = [
    { key: 'clinical_objective', label: 'Objetivo clínico', max: 1000 },
    { key: 'success_criteria', label: 'Criterios de logro', max: 1000 },
    { key: 'contraindications', label: 'Contraindicaciones', max: 1500 },
] as const;
const listFields = [
    { key: 'tags', label: 'Etiquetas' },
    { key: 'materials', label: 'Materiales' },
] as const;
const difficultyLabels = ['Básico', 'Intermedio', 'Avanzado'];

function toggle(
    field: 'modalities' | 'age_groups',
    value: string,
    checked: boolean,
) {
    const current = activity.value[field];
    activity.value[field] = checked
        ? [...new Set([...current, value])]
        : current.filter((entry) => entry !== value);
}
</script>

<template>
    <div class="grid gap-4">
        <fieldset class="grid gap-4 border-t pt-4">
            <legend class="text-lg font-semibold">Clasificación clínica</legend>
            <div class="grid gap-4 md:grid-cols-3">
                <div
                    v-for="field in classification"
                    :key="field.key"
                    class="grid content-start gap-2"
                >
                    <Label :for="`clinical-${field.key}`">{{
                        field.label
                    }}</Label>
                    <Select
                        v-model="activity[field.key]"
                        :disabled="field.key === 'area' && lockedArea"
                    >
                        <SelectTrigger
                            :id="`clinical-${field.key}`"
                            class="w-full"
                            ><SelectValue placeholder="Seleccionar"
                        /></SelectTrigger>
                        <SelectContent
                            ><SelectItem
                                v-for="(label, key) in field.options"
                                :key="key"
                                :value="String(key)"
                                >{{ label }}</SelectItem
                            ></SelectContent
                        >
                    </Select>
                    <InputError :message="errors[field.key]" />
                </div>
                <div class="grid content-start gap-2">
                    <Label for="clinical-difficulty">Nivel</Label>
                    <Select
                        :model-value="String(activity.difficulty_level)"
                        @update:model-value="
                            activity.difficulty_level = Number($event)
                        "
                    >
                        <SelectTrigger id="clinical-difficulty" class="w-full"
                            ><SelectValue
                        /></SelectTrigger>
                        <SelectContent
                            ><SelectItem
                                v-for="(label, index) in difficultyLabels"
                                :key="label"
                                :value="String(index + 1)"
                                >{{ label }}</SelectItem
                            ></SelectContent
                        >
                    </Select>
                    <InputError :message="errors.difficulty_level" />
                </div>
                <div class="grid content-start gap-2">
                    <Label for="clinical-duration">Duración (minutos)</Label>
                    <Input
                        id="clinical-duration"
                        v-model.number="activity.estimated_duration_minutes"
                        type="number"
                        min="1"
                        max="1440"
                    />
                    <InputError :message="errors.estimated_duration_minutes" />
                </div>
                <div class="grid content-start gap-2">
                    <Label for="clinical-frequency">Frecuencia sugerida</Label>
                    <Input
                        id="clinical-frequency"
                        v-model="activity.suggested_frequency"
                        maxlength="150"
                    />
                    <InputError :message="errors.suggested_frequency" />
                </div>
            </div>
            <fieldset
                v-for="field in checkFields"
                :key="field.key"
                class="grid gap-2"
            >
                <legend class="mb-2 text-sm font-medium">
                    {{ field.label }}
                </legend>
                <div class="flex flex-wrap gap-4">
                    <Label
                        v-for="(label, key) in field.options"
                        :key="key"
                        class="flex min-h-8 items-center gap-2"
                    >
                        <Checkbox
                            :model-value="
                                activity[field.key].includes(String(key))
                            "
                            @update:model-value="
                                toggle(field.key, String(key), $event === true)
                            "
                        />
                        {{ label }}
                    </Label>
                </div>
                <InputError
                    :message="
                        errors[field.key] ||
                        Object.entries(errors).find(([key]) =>
                            key.startsWith(field.key + '.'),
                        )?.[1]
                    "
                />
            </fieldset>
            <div class="grid gap-4 md:grid-cols-2">
                <div
                    v-for="field in listFields"
                    :key="field.key"
                    class="grid gap-2"
                >
                    <Label :for="`clinical-${field.key}`">{{
                        field.label
                    }}</Label>
                    <Textarea
                        :id="`clinical-${field.key}`"
                        :model-value="activity[field.key].join('\n')"
                        rows="2"
                        placeholder="Un elemento por línea"
                        @update:model-value="
                            activity[field.key] = $event.split('\n')
                        "
                    />
                    <InputError
                        :message="
                            errors[field.key] ||
                            Object.entries(errors).find(([key]) =>
                                key.startsWith(field.key + '.'),
                            )?.[1]
                        "
                    />
                </div>
            </div>
        </fieldset>
        <fieldset class="grid gap-4 border-t pt-4">
            <legend class="text-lg font-semibold">Guía clínica</legend>
            <div
                v-for="field in clinicalFields"
                :key="field.key"
                class="grid gap-2"
            >
                <Label :for="`clinical-${field.key}`">{{ field.label }}</Label>
                <Textarea
                    :id="`clinical-${field.key}`"
                    v-model="activity[field.key]"
                    rows="2"
                    :maxlength="field.max"
                />
                <InputError :message="errors[field.key]" />
            </div>
            <div class="grid gap-2">
                <p class="text-sm font-medium">
                    Instrucciones para el profesional
                </p>
                <ActivityRichText
                    v-model="activity.clinical_instructions"
                    label="Instrucciones para el profesional"
                />
                <InputError :message="errors.clinical_instructions" />
            </div>
        </fieldset>
        <fieldset class="grid gap-3 border-t pt-4">
            <legend class="text-lg font-semibold">
                Instrucciones para el paciente
            </legend>
            <div
                v-for="(_, index) in activity.patient_instructions"
                :key="index"
                class="grid gap-2"
            >
                <Label :for="`clinical-step-${index}`"
                    >Paso {{ index + 1 }}</Label
                >
                <div class="flex items-start gap-2">
                    <Textarea
                        :id="`clinical-step-${index}`"
                        v-model="activity.patient_instructions[index]"
                        rows="2"
                        maxlength="1500"
                    />
                    <Button
                        v-if="activity.patient_instructions.length > 1"
                        type="button"
                        size="icon"
                        variant="ghost"
                        :aria-label="`Eliminar paso ${index + 1}`"
                        @click="activity.patient_instructions.splice(index, 1)"
                        ><Trash2 aria-hidden="true"
                    /></Button>
                </div>
                <InputError
                    :message="errors[`patient_instructions.${index}`]"
                />
            </div>
            <InputError :message="errors.patient_instructions" />
            <Button
                type="button"
                variant="outline"
                class="w-full sm:w-fit"
                :disabled="activity.patient_instructions.length >= 30"
                @click="activity.patient_instructions.push('')"
                ><Plus aria-hidden="true" /> Agregar paso</Button
            >
        </fieldset>
    </div>
</template>
