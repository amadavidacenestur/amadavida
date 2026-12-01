<script setup lang="ts" generic="TData extends { id: number }">
import { FlexRender, useTable, type ColumnDef } from '@tanstack/vue-table';
import { ArrowDown, ArrowUp, ArrowUpDown, Columns3 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import {
    features,
    type DataTableFeatures,
} from '@/components/dataTableFeatures';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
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

const props = defineProps<{
    data: TData[];
    columns: ColumnDef<DataTableFeatures, TData>[];
    searchLabel: string;
    emptyMessage: string;
    columnWidths?: Record<string, string>;
    columnAlignments?: Record<string, 'center' | 'right'>;
    filters?: {
        id: string;
        label: string;
        options?: { value: string; label: string }[];
    }[];
}>();

const table = useTable({
    features,
    get data() {
        return props.data;
    },
    get columns() {
        return props.columns;
    },
    getRowId: (row: TData) => String(row.id),
    globalFilterFn: 'includesString',
});

const mobileBatchSize = 10;
const mobileLimit = ref(mobileBatchSize);
const mobileSentinel = ref<HTMLElement | null>(null);
const rowsBeforePagination = computed(
    () => table.getPrePaginatedRowModel().rows,
);
const mobileRows = computed(() =>
    rowsBeforePagination.value
        .slice(0, mobileLimit.value)
        .map((row) => row.original),
);
const hasMoreMobileRows = computed(
    () => mobileLimit.value < rowsBeforePagination.value.length,
);

function loadMoreMobileRows() {
    if (hasMoreMobileRows.value) mobileLimit.value += mobileBatchSize;
}

watch(rowsBeforePagination, () => {
    mobileLimit.value = mobileBatchSize;
});
watch(
    [mobileSentinel, mobileLimit],
    ([element], _, onCleanup) => {
        if (!element || typeof IntersectionObserver === 'undefined') return;

        const observer = new IntersectionObserver(
            (entries) => {
                if (entries.some((entry) => entry.isIntersecting))
                    loadMoreMobileRows();
            },
            { rootMargin: '0px 0px 160px 0px' },
        );
        observer.observe(element);
        onCleanup(() => observer.disconnect());
    },
    { flush: 'post' },
);

function columnAlignment(id: string) {
    const alignment = props.columnAlignments?.[id];

    if (alignment === 'center') return 'text-center';
    if (alignment === 'right') return 'text-right';
    return undefined;
}

function reset() {
    table.setGlobalFilter('');
    table.resetColumnFilters();
}
</script>

<template>
    <div class="grid min-w-0 gap-4">
        <div class="flex flex-wrap items-center gap-2">
            <Input
                type="search"
                class="min-h-10 w-full sm:w-56"
                :aria-label="searchLabel"
                :placeholder="searchLabel"
                :model-value="String(table.atoms.globalFilter.get() ?? '')"
                @update:model-value="table.setGlobalFilter(String($event))"
            />
            <template v-for="filter in filters" :key="filter.id">
                <Select
                    v-if="filter.options"
                    :model-value="
                        String(
                            table.getColumn(filter.id)?.getFilterValue() ??
                                '__all',
                        )
                    "
                    @update:model-value="
                        table
                            .getColumn(filter.id)
                            ?.setFilterValue(
                                $event === '__all' ? undefined : $event,
                            )
                    "
                >
                    <SelectTrigger
                        :aria-label="filter.label"
                        class="max-w-full"
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="__all"
                            >Todos · {{ filter.label }}</SelectItem
                        >
                        <SelectItem
                            v-for="option in filter.options"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </SelectItem>
                    </SelectContent>
                </Select>
                <Input
                    v-else
                    type="date"
                    class="w-auto"
                    :aria-label="filter.label"
                    :model-value="
                        String(
                            table.getColumn(filter.id)?.getFilterValue() ?? '',
                        )
                    "
                    @update:model-value="
                        table
                            .getColumn(filter.id)
                            ?.setFilterValue($event || undefined)
                    "
                />
            </template>
            <Button
                v-if="
                    table.atoms.globalFilter.get() ||
                    table.atoms.columnFilters.get().length
                "
                type="button"
                variant="ghost"
                @click="reset"
            >
                Limpiar filtros
            </Button>
            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <Button
                        type="button"
                        variant="outline"
                        :class="
                            $slots.mobile
                                ? 'ml-auto hidden md:inline-flex'
                                : 'ml-auto'
                        "
                    >
                        <Columns3 aria-hidden="true" /> Columnas
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end">
                    <DropdownMenuCheckboxItem
                        v-for="column in table
                            .getAllLeafColumns()
                            .filter((item) => item.getCanHide())"
                        :key="column.id"
                        :model-value="column.getIsVisible()"
                        @update:model-value="
                            column.toggleVisibility($event === true)
                        "
                    >
                        {{ column.columnDef.header }}
                    </DropdownMenuCheckboxItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </div>

        <template v-if="rowsBeforePagination.length">
            <div :class="['min-w-0', $slots.mobile ? 'hidden md:block' : '']">
                <Table :class="columnWidths ? 'table-fixed' : undefined">
                    <colgroup v-if="columnWidths">
                        <col
                            v-for="column in table.getVisibleLeafColumns()"
                            :key="column.id"
                            :style="{ width: columnWidths[column.id] }"
                        />
                    </colgroup>
                    <TableHeader>
                        <TableRow
                            v-for="group in table.getHeaderGroups()"
                            :key="group.id"
                        >
                            <TableHead
                                v-for="header in group.headers"
                                :key="header.id"
                                :class="[
                                    columnWidths
                                        ? 'whitespace-normal'
                                        : undefined,
                                    columnAlignment(header.column.id),
                                ]"
                                :aria-sort="
                                    header.column.getIsSorted() === 'asc'
                                        ? 'ascending'
                                        : header.column.getIsSorted() === 'desc'
                                          ? 'descending'
                                          : undefined
                                "
                            >
                                <Button
                                    v-if="
                                        !header.isPlaceholder &&
                                        header.column.getCanSort()
                                    "
                                    type="button"
                                    size="sm"
                                    variant="ghost"
                                    :class="[
                                        columnWidths
                                            ? 'h-auto min-h-8 max-w-full whitespace-normal [&_svg]:shrink-0'
                                            : undefined,
                                        columnAlignments?.[header.column.id] ===
                                        'center'
                                            ? 'justify-center gap-1 px-0 text-center [&_svg]:size-3'
                                            : columnAlignments?.[
                                                    header.column.id
                                                ] === 'right'
                                              ? 'justify-end px-0 text-right'
                                              : '-ml-2 justify-start text-left',
                                    ]"
                                    @click="
                                        header.column.getToggleSortingHandler()?.(
                                            $event,
                                        )
                                    "
                                >
                                    <FlexRender :header="header" />
                                    <ArrowDown
                                        v-if="
                                            header.column.getIsSorted() ===
                                            'desc'
                                        "
                                        aria-hidden="true"
                                    />
                                    <ArrowUp
                                        v-else-if="
                                            header.column.getIsSorted() ===
                                            'asc'
                                        "
                                        aria-hidden="true"
                                    />
                                    <ArrowUpDown v-else aria-hidden="true" />
                                </Button>
                                <FlexRender
                                    v-else-if="!header.isPlaceholder"
                                    :header="header"
                                />
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="row in table.getRowModel().rows"
                            :key="row.id"
                        >
                            <TableCell
                                v-for="cell in row.getVisibleCells()"
                                :key="cell.id"
                                :class="[
                                    columnWidths
                                        ? 'wrap-anywhere whitespace-normal'
                                        : undefined,
                                    columnAlignment(cell.column.id),
                                ]"
                            >
                                <slot
                                    v-if="cell.column.id === 'actions'"
                                    name="actions"
                                    :row="row.original"
                                />
                                <FlexRender v-else :cell="cell" />
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>
            <div
                v-if="$slots.mobile"
                class="md:hidden [&>ul]:grid [&>ul]:gap-4 [&>ul>li]:min-w-0 [&>ul>li]:rounded-lg [&>ul>li]:border [&>ul>li]:border-border [&>ul>li]:bg-background [&>ul>li]:p-4"
            >
                <slot name="mobile" :rows="mobileRows" />
                <div
                    v-if="hasMoreMobileRows"
                    ref="mobileSentinel"
                    class="flex justify-center pt-4"
                >
                    <Button
                        type="button"
                        variant="outline"
                        class="min-h-11"
                        @click="loadMoreMobileRows"
                    >
                        Cargar más
                    </Button>
                </div>
                <p class="sr-only" aria-live="polite">
                    {{ mobileRows.length }} de
                    {{ rowsBeforePagination.length }} resultados mostrados
                </p>
            </div>
        </template>
        <p v-else class="py-3 text-sm text-muted-foreground" role="status">
            {{
                data.length
                    ? 'No hay resultados para estos filtros.'
                    : emptyMessage
            }}
        </p>

        <div
            v-if="table.getRowModel().rows.length"
            class="flex-wrap items-center justify-between gap-2 text-sm"
            :class="$slots.mobile ? 'hidden md:flex' : 'flex'"
        >
            <p aria-live="polite" class="text-muted-foreground">
                {{ table.getRowCount() }} resultados · Página
                {{ table.atoms.pagination.get().pageIndex + 1 }} de
                {{ table.getPageCount() }}
            </p>
            <div class="flex flex-wrap gap-2">
                <Select
                    :model-value="String(table.atoms.pagination.get().pageSize)"
                    @update:model-value="table.setPageSize(Number($event))"
                >
                    <SelectTrigger aria-label="Filas por página"
                        ><SelectValue
                    /></SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            v-for="size in [10, 20, 50]"
                            :key="size"
                            :value="String(size)"
                            >{{ size }} filas</SelectItem
                        >
                    </SelectContent>
                </Select>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    :disabled="!table.getCanPreviousPage()"
                    @click="table.previousPage()"
                    >Anterior</Button
                >
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    :disabled="!table.getCanNextPage()"
                    @click="table.nextPage()"
                    >Siguiente</Button
                >
            </div>
        </div>
    </div>
</template>
