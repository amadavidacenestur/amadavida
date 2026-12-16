<script setup lang="ts">
import ActivityRichText from '@/components/ActivityRichText.vue';
import { Badge } from '@/components/ui/badge';
import { categoryLabel, type ClinicalActivity } from '@/types/clinicalActivity';

defineProps<{ activity: ClinicalActivity }>();

const evaluationLabels: Record<string, string> = {
    boolean_status: 'Cumplido o pendiente',
    likert_5: 'Escala de 1 a 5',
    percentage: 'Porcentaje',
};
const modalityLabels: Record<string, string> = {
    individual: 'Individual',
    grupal: 'Grupal',
    familiar: 'Familiar',
    tarea_casa: 'Tarea en casa',
};
const ageLabels: Record<string, string> = {
    ninos: 'Niñas y niños',
    adolescentes: 'Adolescentes',
    adultos: 'Adultos',
    adulto_mayor: 'Adultos mayores',
};
</script>

<template>
    <section
        class="grid gap-4 border-t pt-4"
        aria-label="Orientación profesional"
    >
        <h2 class="text-lg font-semibold">Orientación profesional</h2>
        <div class="flex flex-wrap gap-2">
            <Badge variant="outline">{{ activity.code }}</Badge>
            <Badge variant="outline">{{
                activity.area === 'psicologia'
                    ? 'Psicología'
                    : 'Psicorrehabilitación'
            }}</Badge>
            <Badge variant="outline">{{
                categoryLabel(activity.category_slug)
            }}</Badge>
            <Badge
                v-for="tag in activity.tags"
                :key="tag"
                variant="secondary"
                >{{ tag }}</Badge
            >
        </div>
        <dl class="grid gap-4 text-sm sm:grid-cols-2">
            <div>
                <dt class="font-medium">Nivel</dt>
                <dd>
                    {{
                        ['Básico', 'Intermedio', 'Avanzado'][
                            activity.difficulty_level - 1
                        ]
                    }}
                </dd>
            </div>
            <div>
                <dt class="font-medium">Duración y frecuencia</dt>
                <dd>
                    {{ activity.estimated_duration_minutes }} min ·
                    {{ activity.suggested_frequency }}
                </dd>
            </div>
            <div>
                <dt class="font-medium">Modalidades</dt>
                <dd>
                    {{
                        activity.modalities
                            .map((key) => modalityLabels[key])
                            .join(', ')
                    }}
                </dd>
            </div>
            <div>
                <dt class="font-medium">Grupos de edad</dt>
                <dd>
                    {{
                        activity.age_groups
                            .map((key) => ageLabels[key])
                            .join(', ')
                    }}
                </dd>
            </div>
            <div>
                <dt class="font-medium">Materiales</dt>
                <dd>
                    {{
                        activity.materials.join(', ') ||
                        'Sin materiales adicionales'
                    }}
                </dd>
            </div>
            <div>
                <dt class="font-medium">Evaluación</dt>
                <dd>{{ evaluationLabels[activity.evaluation_type] }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="font-medium">Objetivo clínico</dt>
                <dd>{{ activity.clinical_objective }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="font-medium">Instrucciones clínicas</dt>
                <dd>
                    <ActivityRichText
                        :model-value="activity.clinical_instructions"
                        label="Instrucciones clínicas"
                        readonly
                    />
                </dd>
            </div>
            <div>
                <dt class="font-medium">Criterios de logro</dt>
                <dd>{{ activity.success_criteria }}</dd>
            </div>
            <div>
                <dt class="font-medium">Contraindicaciones</dt>
                <dd>{{ activity.contraindications }}</dd>
            </div>
        </dl>
    </section>
</template>
