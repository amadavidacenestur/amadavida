<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import {
    Clock3,
    Ellipsis,
    ChevronLeft,
    ChevronRight,
    ArrowUpDown,
} from '@lucide/vue';
import { FlexRender, useTable, type SortingState } from '@tanstack/vue-table';
import { watchDebounced } from '@vueuse/core';
import { computed, ref, watch } from 'vue';
import MobileTableRow from '@/components/MobileTableRow.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Empty, EmptyHeader, EmptyTitle } from '@/components/ui/empty';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { duplicate, index } from '@/routes/therapeuticActivityCatalog';
import { categoryLabel } from '@/types/clinicalActivity';
import { catalogFeatures, columns } from './columns';
import type {
    CatalogEntry,
    CatalogFacet,
    CatalogFacets,
    CatalogPagination,
    CatalogQuery,
    CatalogSort,
} from './catalogTypes';
import ArchiveActivitySheet from './ArchiveActivitySheet.vue';
import ActivityQuickPreview from './ActivityQuickPreview.vue';
import DataTableToolbar from './DataTableToolbar.vue';
import DataTableViewOptions from './DataTableViewOptions.vue';

const props = defineProps<{
    entries: CatalogEntry[];
    filters: CatalogQuery;
    facets: CatalogFacets;
    pagination: CatalogPagination;
    canAssign: boolean;
}>();
const emit = defineEmits<{
    assign: [ids: number[]];
    protocol: [entries: CatalogEntry[]];
}>();
const search = ref(props.filters.q ?? '');
const draftFilters = ref<CatalogQuery>({ ...props.filters });
let requestedSearch = search.value;
const loading = ref(false);
const removing = ref<CatalogEntry | null>(null);
const facetIds: CatalogFacet[] = [
    'area',
    'category',
    'difficulty',
    'modalities',
    'age_groups',
];

const table = useTable({
    features: catalogFeatures(() => props.facets),
    data: computed(() => props.entries),
    columns,
    getRowId: (row: CatalogEntry) => String(row.id),
    getRowCanExpand: () => true,
    enableMultiSort: false,
    enableRowSelection: computed(() => props.canAssign),
    manualPagination: true,
    manualFiltering: true,
    manualSorting: true,
    rowCount: computed(() => props.pagination.total),
    initialState: {
        columnVisibility: {
            age_groups: false,
            frequency: false,
            category: false,
            modalities: false,
        },
    },
    state: computed(() => ({
        pagination: {
            pageIndex: props.pagination.page - 1,
            pageSize: props.pagination.perPage,
        },
        sorting: [
            {
                id: props.filters.sort ?? 'created',
                desc: props.filters.direction !== 'asc',
            },
        ],
        columnFilters: facetIds.flatMap((id) =>
            props.filters[id]?.length ? [{ id, value: props.filters[id] }] : [],
        ),
    })),
    onSortingChange: (updater) => {
        const current: SortingState = [
            {
                id: props.filters.sort ?? 'created',
                desc: props.filters.direction !== 'asc',
            },
        ];
        const [sort] =
            typeof updater === 'function' ? updater(current) : updater;
        visit({
            sort: sort?.id as CatalogSort | undefined,
            direction: sort ? (sort.desc ? 'desc' : 'asc') : undefined,
            page: 1,
        });
    },
    onPaginationChange: (updater) => {
        const current = {
            pageIndex: props.pagination.page - 1,
            pageSize: props.pagination.perPage,
        };
        const next = typeof updater === 'function' ? updater(current) : updater;
        visit({
            page: next.pageSize === current.pageSize ? next.pageIndex + 1 : 1,
            per_page: next.pageSize,
        });
    },
});
const selected = computed(() =>
    table.getFilteredSelectedRowModel().rows.map((row) => row.original),
);
const counts = computed(
    () =>
        Object.fromEntries(
            facetIds.map((id) => [
                id,
                table.getColumn(id)?.getFacetedUniqueValues() ?? new Map(),
            ]),
        ) as Record<CatalogFacet, Map<string, number>>,
);
const options = computed(() =>
    [
        { id: 'code', label: 'Código' },
        { id: 'age_groups', label: 'Grupos de edad' },
        { id: 'frequency', label: 'Frecuencia sugerida' },
    ].map((option) => ({
        ...option,
        visible: table.getColumn(option.id)?.getIsVisible() ?? false,
    })),
);

function visit(patch: Partial<CatalogQuery>, replace = false, clear = false) {
    const query = {
        ...(clear ? {} : draftFilters.value),
        q: search.value.trim() || undefined,
        ...patch,
    };
    draftFilters.value = query;
    requestedSearch = query.q ?? '';
    router.get(index.url(), query, {
        preserveState: true,
        preserveScroll: true,
        replace,
        only: ['templates', 'facets', 'pagination', 'catalogQuery'],
        onStart: () => {
            loading.value = true;
        },
        onFinish: () => {
            loading.value = false;
        },
    });
}
watch(
    () => props.filters,
    (filters, previous) => {
        draftFilters.value = { ...filters };
        if (
            search.value.trim() === requestedSearch ||
            search.value.trim() === (previous.q ?? '')
        ) {
            search.value = filters.q ?? '';
        }
        table.resetRowSelection();
        table.resetExpanded();
    },
);
watchDebounced(
    search,
    (query) => {
        if (query.trim() !== (props.filters.q ?? '')) visit({ page: 1 }, true);
    },
    { debounce: 320 },
);

function clearFilters() {
    search.value = '';
    visit(
        {
            page: 1,
            per_page: props.pagination.perPage,
            sort: props.filters.sort,
            direction: props.filters.direction,
        },
        false,
        true,
    );
}

function link(entry: CatalogEntry, edit = false) {
    return index({
        query: {
            ...props.filters,
            template: entry.id,
            ...(edit ? { edit: 1 } : {}),
        },
    });
}

function openRow(entry: CatalogEntry) {
    if (!window.getSelection()?.toString()) router.visit(link(entry));
}
</script>

<template>
    <div class="grid min-w-0 gap-4" :aria-busy="loading">
        <DataTableToolbar
            v-model="search"
            :filters="draftFilters"
            :counts="counts"
            @filter="visit({ ...$event, page: 1 })"
            @clear="clearFilters"
        >
            <div class="ms-auto hidden md:block">
                <DataTableViewOptions
                    :options="options"
                    @toggle="
                        (id, visible) =>
                            table.getColumn(id)?.toggleVisibility(visible)
                    "
                />
            </div>
        </DataTableToolbar>

        <Empty v-if="!entries.length" class="border">
            <EmptyHeader
                ><EmptyTitle
                    >No hay actividades para estos filtros</EmptyTitle
                ></EmptyHeader
            >
        </Empty>
        <Table v-else class="hidden w-full table-auto md:table">
            <TableHeader>
                <TableRow
                    v-for="group in table.getHeaderGroups()"
                    :key="group.id"
                >
                    <TableHead
                        v-for="header in group.headers.filter(
                            (item) =>
                                item.column.id !== 'code' &&
                                (canAssign || item.column.id !== 'select'),
                        )"
                        :key="header.id"
                        :class="{
                            'text-end': header.column.id === 'actions',
                            'w-10': ['expand', 'select'].includes(
                                header.column.id,
                            ),
                        }"
                        :aria-sort="
                            header.column.getIsSorted() === 'asc'
                                ? 'ascending'
                                : header.column.getIsSorted() === 'desc'
                                  ? 'descending'
                                  : undefined
                        "
                    >
                        <Button
                            v-if="header.column.getCanSort()"
                            variant="ghost"
                            class="px-0 font-medium hover:bg-transparent"
                            @click="header.column.toggleSorting()"
                        >
                            <FlexRender
                                :render="header.column.columnDef.header"
                                :props="header.getContext()"
                            />
                            <ArrowUpDown aria-hidden="true" class="size-3.5" />
                        </Button>
                        <FlexRender
                            v-else
                            :render="header.column.columnDef.header"
                            :props="header.getContext()"
                        />
                    </TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <template v-for="row in table.getRowModel().rows" :key="row.id">
                    <TableRow
                        tabindex="0"
                        class="cursor-pointer"
                        :data-state="
                            row.getIsSelected() ? 'selected' : undefined
                        "
                        @click="openRow(row.original)"
                        @keydown.enter.self="router.visit(link(row.original))"
                    >
                        <TableCell
                            v-for="cell in row
                                .getVisibleCells()
                                .filter(
                                    (item) =>
                                        item.column.id !== 'code' &&
                                        (canAssign ||
                                            item.column.id !== 'select'),
                                )"
                            :key="cell.id"
                            class="align-top"
                            :class="{
                                'whitespace-normal':
                                    cell.column.id === 'title' ||
                                    cell.column.id === 'area',
                            }"
                        >
                            <div
                                v-if="cell.column.id === 'actions'"
                                class="flex justify-end gap-1"
                                @click.stop
                            >
                                <Button
                                    v-if="canAssign"
                                    size="sm"
                                    @click="emit('assign', [row.original.id])"
                                    >Asignar</Button
                                >
                                <DropdownMenu>
                                    <DropdownMenuTrigger as-child>
                                        <Button
                                            size="icon"
                                            variant="ghost"
                                            :aria-label="`Acciones de ${row.original.title}`"
                                            ><Ellipsis aria-hidden="true"
                                        /></Button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent align="end">
                                        <DropdownMenuItem as-child
                                            ><Link :href="link(row.original)"
                                                >Ver ficha completa</Link
                                            ></DropdownMenuItem
                                        >
                                        <DropdownMenuItem
                                            v-if="row.original.duplicable"
                                            @select="
                                                router.post(
                                                    duplicate.url(
                                                        row.original.id,
                                                    ),
                                                )
                                            "
                                            >Duplicar y
                                            personalizar</DropdownMenuItem
                                        >
                                        <DropdownMenuItem
                                            v-if="row.original.editable"
                                            as-child
                                            ><Link
                                                :href="link(row.original, true)"
                                                >Editar</Link
                                            ></DropdownMenuItem
                                        >
                                        <template v-if="row.original.deletable">
                                            <DropdownMenuSeparator />
                                            <DropdownMenuItem
                                                variant="destructive"
                                                @select="
                                                    removing = row.original
                                                "
                                                >Eliminar</DropdownMenuItem
                                            >
                                        </template>
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            </div>
                            <div
                                v-else-if="
                                    cell.column.id === 'select' ||
                                    cell.column.id === 'expand' ||
                                    cell.column.id === 'difficulty'
                                "
                                @click.stop
                            >
                                <FlexRender
                                    :render="cell.column.columnDef.cell"
                                    :props="cell.getContext()"
                                />
                            </div>
                            <FlexRender
                                v-else
                                :render="cell.column.columnDef.cell"
                                :props="cell.getContext()"
                            />
                        </TableCell>
                    </TableRow>
                    <TableRow
                        v-if="row.getIsExpanded()"
                        class="bg-muted/30 hover:bg-muted/30"
                    >
                        <TableCell
                            :colspan="
                                row.getVisibleCells().length -
                                (table.getColumn('code')?.getIsVisible()
                                    ? 1
                                    : 0) -
                                (canAssign ? 0 : 1)
                            "
                            class="whitespace-normal"
                        >
                            <ActivityQuickPreview
                                :activity-id="row.original.id"
                            />
                        </TableCell>
                    </TableRow>
                </template>
            </TableBody>
        </Table>

        <ul v-if="entries.length" class="grid gap-2 md:hidden">
            <li v-if="canAssign" class="flex items-center gap-2 text-sm">
                <Checkbox
                    id="catalog-select-mobile"
                    :model-value="
                        table.getIsAllPageRowsSelected()
                            ? true
                            : table.getIsSomePageRowsSelected()
                              ? 'indeterminate'
                              : false
                    "
                    @update:model-value="
                        table.toggleAllPageRowsSelected($event === true)
                    "
                />
                <label for="catalog-select-mobile"
                    >Seleccionar esta página</label
                >
            </li>
            <li
                v-for="row in table.getRowModel().rows"
                :key="row.id"
                class="grid items-center gap-2"
                :class="
                    canAssign ? 'grid-cols-[auto_minmax(0,1fr)]' : 'grid-cols-1'
                "
            >
                <Checkbox
                    v-if="canAssign"
                    :aria-label="`Seleccionar ${row.original.title}`"
                    :model-value="row.getIsSelected()"
                    @update:model-value="row.toggleSelected($event === true)"
                />
                <ul class="min-w-0">
                    <MobileTableRow
                        :href="link(row.original).url"
                        :title="row.original.title"
                        :status="
                            row.original.scope === 'system'
                                ? 'Estándar'
                                : 'Propia'
                        "
                        :subtitle="categoryLabel(row.original.category)"
                        :metadata="row.original.code ?? undefined"
                        :trailing="
                            row.original.duration
                                ? `${row.original.duration} min`
                                : undefined
                        "
                    >
                        <template #icon>
                            <Clock3
                                class="mt-0.5 size-4 text-muted-foreground"
                                aria-hidden="true"
                            />
                        </template>
                    </MobileTableRow>
                </ul>
            </li>
        </ul>

        <div
            class="flex flex-wrap items-center justify-between gap-2 text-sm text-muted-foreground"
        >
            <span
                >{{ pagination.total }} actividades · Página
                {{ pagination.page }} de {{ pagination.lastPage }}</span
            >
            <div class="flex items-center gap-1">
                <Select
                    :model-value="String(pagination.perPage)"
                    @update:model-value="table.setPageSize(Number($event))"
                >
                    <SelectTrigger aria-label="Actividades por página"
                        ><SelectValue
                    /></SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            v-for="size in [10, 20, 50]"
                            :key="size"
                            :value="String(size)"
                            >{{ size }} por página</SelectItem
                        >
                    </SelectContent>
                </Select>
                <Button
                    variant="outline"
                    size="icon"
                    :disabled="!table.getCanPreviousPage() || loading"
                    aria-label="Página anterior"
                    @click="table.previousPage()"
                    ><ChevronLeft
                /></Button>
                <Button
                    variant="outline"
                    size="icon"
                    :disabled="!table.getCanNextPage() || loading"
                    aria-label="Página siguiente"
                    @click="table.nextPage()"
                    ><ChevronRight
                /></Button>
            </div>
        </div>

        <div
            v-if="canAssign && selected.length"
            class="sticky bottom-16 z-20 grid gap-2 rounded-lg border bg-background p-3 shadow-md md:bottom-3 md:flex md:items-center"
            aria-live="polite"
        >
            <p class="me-auto text-sm font-medium">
                {{ selected.length }}
                {{
                    selected.length === 1
                        ? 'actividad seleccionada'
                        : 'actividades seleccionadas'
                }}
            </p>
            <div class="grid gap-2 sm:flex">
                <Button
                    :disabled="loading"
                    @click="
                        emit(
                            'assign',
                            selected.map((entry) => entry.id),
                        )
                    "
                    >Asignar selección a paciente</Button
                >
                <Button
                    variant="outline"
                    :disabled="loading"
                    @click="emit('protocol', selected)"
                    >Guardar como protocolo</Button
                >
            </div>
        </div>

        <ArchiveActivitySheet
            v-if="removing"
            :activity="removing"
            @close="removing = null"
            @archived="
                removing = null;
                table.resetRowSelection();
            "
        />
    </div>
</template>
