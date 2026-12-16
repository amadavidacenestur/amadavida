export type CatalogEntry = {
    id: number;
    title: string;
    code: string | null;
    scope: 'system' | 'custom';
    area: string | null;
    category: string | null;
    categorySlug: string | null;
    editable: boolean;
    deletable: boolean;
    duplicable: boolean;
    difficulty: number | null;
    duration: number | null;
    modalities: string[];
    ageGroups: string[];
    frequency: string | null;
    createdOn: string | null;
};

export type CatalogFacet =
    | 'area'
    | 'category'
    | 'difficulty'
    | 'modalities'
    | 'age_groups';
export type CatalogFacets = Record<CatalogFacet, Record<string, number>>;
export type CatalogSort = 'title' | 'difficulty' | 'duration' | 'created';
export type CatalogQuery = Partial<Record<CatalogFacet, string[]>> & {
    q?: string;
    scope?: CatalogEntry['scope'];
    sort?: CatalogSort;
    direction?: 'asc' | 'desc';
    page?: number;
    per_page?: number;
};

export type CatalogPagination = {
    page: number;
    perPage: number;
    total: number;
    lastPage: number;
};

export const areaLabels: Record<string, string> = {
    psicologia: 'Psicología',
    psicorehabilitacion: 'Psicorrehabilitación',
};
export const difficultyLabels: Record<string, string> = {
    1: 'Básico',
    2: 'Intermedio',
    3: 'Avanzado',
};
export const modalityLabels: Record<string, string> = {
    individual: 'Individual',
    grupal: 'Grupal',
    familiar: 'Familiar',
    tarea_casa: 'Tarea en casa',
};
export const ageGroupLabels: Record<string, string> = {
    ninos: 'Niñas y niños',
    adolescentes: 'Adolescentes',
    adultos: 'Adultos',
    adulto_mayor: 'Adultos mayores',
};
