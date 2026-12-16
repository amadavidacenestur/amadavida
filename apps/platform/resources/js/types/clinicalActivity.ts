export type ClinicalActivityFields = {
    area: string;
    category_slug: string;
    tags: string[];
    modalities: string[];
    age_groups: string[];
    difficulty_level: number;
    estimated_duration_minutes: number;
    suggested_frequency: string;
    materials: string[];
    clinical_objective: string;
    clinical_instructions: string;
    patient_instructions: string[];
    success_criteria: string;
    evaluation_type: string;
    contraindications: string;
};

export type ClinicalActivity = ClinicalActivityFields & {
    code: string;
    scope: 'system' | 'custom';
    title: string;
};

export const categoryLabels: Record<string, string> = {
    regulacion_emocional: 'Regulación emocional',
    reestructuracion_cognitiva: 'Reestructuración cognitiva',
    rehabilitacion_neuropsicologica: 'Rehabilitación neuropsicológica',
    habilidades_sociales: 'Habilidades sociales',
    autonomia_avd: 'Autonomía en actividades de la vida diaria',
    psicoeducacion: 'Psicoeducación',
    prevencion_recaidas: 'Prevención de recaídas',
};

export function categoryLabel(category: string | null): string {
    return category ? (categoryLabels[category] ?? category) : 'Sin categoría';
}

export function newClinicalActivity(): ClinicalActivityFields {
    return {
        area: '',
        category_slug: '',
        tags: [],
        modalities: [],
        age_groups: [],
        difficulty_level: 1,
        estimated_duration_minutes: 15,
        suggested_frequency: '',
        materials: [],
        clinical_objective: '',
        clinical_instructions: '',
        patient_instructions: [''],
        success_criteria: '',
        evaluation_type: '',
        contraindications: '',
    };
}

export type ActivityProtocol = {
    id: number;
    name: string;
    description: string;
    weeks: number;
    items: {
        id: number;
        title: string;
        week: number;
        frequency: string | null;
        instructions?: string | null;
    }[];
};

export type AssignmentTemplate = {
    id: number;
    title: string;
    category: string | null;
    categorySlug: string | null;
    instructions: string;
    frequency: string | null;
};
