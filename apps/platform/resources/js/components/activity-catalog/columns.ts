import {
    columnFacetingFeature,
    columnFilteringFeature,
    columnVisibilityFeature,
    createColumnHelper,
    createExpandedRowModel,
    createFacetedRowModel,
    rowExpandingFeature,
    rowPaginationFeature,
    rowSelectionFeature,
    rowSortingFeature,
    tableFeatures,
} from '@tanstack/vue-table';
import {
    ChevronDown,
    ChevronRight,
    Clock3,
    Home,
    ShieldCheck,
    UserRound,
    UsersRound,
    Users,
} from '@lucide/vue';
import { h } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { categoryLabel } from '@/types/clinicalActivity';
import {
    ageGroupLabels,
    areaLabels,
    difficultyLabels,
    modalityLabels,
    type CatalogEntry,
    type CatalogFacets,
    type CatalogFacet,
} from './catalogTypes';

export function catalogFeatures(getFacets: () => CatalogFacets) {
    return tableFeatures({
        columnFilteringFeature,
        columnVisibilityFeature,
        columnFacetingFeature,
        rowExpandingFeature,
        rowPaginationFeature,
        rowSelectionFeature,
        rowSortingFeature,
        expandedRowModel: createExpandedRowModel(),
        facetedRowModel: createFacetedRowModel(),
        facetedUniqueValues: (_, id) => () =>
            new Map(Object.entries(getFacets()[id as CatalogFacet] ?? {})),
    });
}

const modalityIcons = {
    individual: UserRound,
    grupal: UsersRound,
    familiar: Users,
    tarea_casa: Home,
};
const categoryColors: Record<string, string> = {
    regulacion_emocional: 'bg-violet-50 text-violet-900',
    reestructuracion_cognitiva: 'bg-blue-50 text-blue-900',
    rehabilitacion_neuropsicologica: 'bg-teal-50 text-teal-900',
    habilidades_sociales: 'bg-indigo-50 text-indigo-900',
    autonomia_avd: 'bg-emerald-50 text-emerald-900',
    psicoeducacion: 'bg-amber-50 text-amber-900',
    prevencion_recaidas: 'bg-rose-50 text-rose-900',
};
const column = createColumnHelper<
    ReturnType<typeof catalogFeatures>,
    CatalogEntry
>();

export const columns = column.columns([
    column.display({
        id: 'select',
        header: ({ table }) =>
            h(Checkbox, {
                'aria-label': 'Seleccionar las actividades de esta página',
                modelValue: table.getIsAllPageRowsSelected()
                    ? true
                    : table.getIsSomePageRowsSelected()
                      ? 'indeterminate'
                      : false,
                'onUpdate:modelValue': (value) =>
                    table.toggleAllPageRowsSelected(value === true),
            }),
        cell: ({ row }) =>
            h(Checkbox, {
                'aria-label': `Seleccionar ${row.original.title}`,
                modelValue: row.getIsSelected(),
                'onUpdate:modelValue': (value) =>
                    row.toggleSelected(value === true),
            }),
    }),
    column.display({
        id: 'expand',
        header: 'Vista',
        cell: ({ row }) =>
            h(
                Button,
                {
                    size: 'icon',
                    variant: 'ghost',
                    'aria-expanded': row.getIsExpanded(),
                    'aria-label': row.getIsExpanded()
                        ? 'Cerrar vista rápida'
                        : 'Abrir vista rápida',
                    onClick: () => row.toggleExpanded(),
                },
                () =>
                    h(row.getIsExpanded() ? ChevronDown : ChevronRight, {
                        'aria-hidden': true,
                    }),
            ),
    }),
    column.accessor('title', {
        header: 'Actividad',
        enableHiding: false,
        cell: ({ row, table }) => {
            const entry = row.original;
            return h('div', { class: 'grid gap-1 whitespace-normal' }, [
                h('span', { class: 'font-semibold' }, entry.title),
                entry.code && table.getColumn('code')?.getIsVisible()
                    ? h(
                          'span',
                          { class: 'font-mono text-xs text-muted-foreground' },
                          entry.code,
                      )
                    : null,
                h(
                    Badge,
                    {
                        variant:
                            entry.scope === 'system' ? 'outline' : 'secondary',
                    },
                    () =>
                        entry.scope === 'system'
                            ? [
                                  h(ShieldCheck, { 'aria-hidden': true }),
                                  'Estándar',
                              ]
                            : 'Propia',
                ),
            ]);
        },
    }),
    column.accessor('area', {
        header: 'Taxonomía',
        enableSorting: false,
        cell: ({ row }) =>
            h('div', { class: 'flex flex-wrap gap-1 whitespace-normal' }, [
                row.original.area
                    ? h(
                          Badge,
                          {
                              variant: 'outline',
                              class:
                                  row.original.area === 'psicologia'
                                      ? 'bg-secondary text-secondary-foreground'
                                      : 'bg-teal-50 text-teal-900',
                          },
                          () => areaLabels[row.original.area ?? ''],
                      )
                    : null,
                row.original.category
                    ? h(
                          Badge,
                          {
                              variant: 'outline',
                              class: categoryColors[
                                  row.original.categorySlug ?? ''
                              ],
                          },
                          () => categoryLabel(row.original.category),
                      )
                    : null,
            ]),
    }),
    column.accessor('difficulty', {
        header: 'Parámetros clínicos',
        cell: ({ row }) => {
            const item = row.original;
            return h('div', { class: 'grid gap-1.5' }, [
                item.difficulty
                    ? h(
                          Badge,
                          { variant: 'secondary' },
                          () => difficultyLabels[item.difficulty ?? 0],
                      )
                    : null,
                item.duration
                    ? h(
                          'span',
                          {
                              class: 'flex items-center gap-1 text-xs text-muted-foreground',
                          },
                          [
                              h(Clock3, {
                                  class: 'size-3.5',
                                  'aria-hidden': true,
                              }),
                              `${item.duration} min`,
                          ],
                      )
                    : null,
                item.modalities.length
                    ? h(TooltipProvider, {}, () =>
                          h(
                              'div',
                              { class: 'flex gap-2' },
                              item.modalities.map((modality) =>
                                  h(Tooltip, { key: modality }, () => [
                                      h(TooltipTrigger, { asChild: true }, () =>
                                          h(
                                              'button',
                                              {
                                                  type: 'button',
                                                  'aria-label':
                                                      modalityLabels[modality],
                                                  class: 'text-muted-foreground',
                                              },
                                              [
                                                  h(
                                                      modalityIcons[
                                                          modality as keyof typeof modalityIcons
                                                      ] ?? UserRound,
                                                      {
                                                          class: 'size-4',
                                                          'aria-hidden': true,
                                                      },
                                                  ),
                                              ],
                                          ),
                                      ),
                                      h(
                                          TooltipContent,
                                          {},
                                          () => modalityLabels[modality],
                                      ),
                                  ]),
                              ),
                          ),
                      )
                    : null,
            ]);
        },
    }),
    column.accessor('ageGroups', {
        id: 'age_groups',
        header: 'Edades',
        enableSorting: false,
        cell: ({ row }) =>
            row.original.ageGroups
                .map((key) => ageGroupLabels[key])
                .join(', ') || '—',
    }),
    column.accessor('frequency', {
        header: 'Frecuencia sugerida',
        enableSorting: false,
        cell: ({ row }) => row.original.frequency ?? '—',
    }),
    column.accessor('code', { header: 'Código', enableSorting: false }),
    column.accessor('categorySlug', { id: 'category', enableSorting: false }),
    column.accessor('modalities', { enableSorting: false }),
    column.display({ id: 'actions', header: 'Acciones', enableHiding: false }),
]);
