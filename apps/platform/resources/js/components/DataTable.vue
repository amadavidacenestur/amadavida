<script setup lang="ts" generic="TData extends { id: number }">
import { FlexRender, useTable, type ColumnDef } from '@tanstack/vue-table';
import {
    ArrowDown,
    ArrowUp,
    ArrowUpDown,
    Check,
    ChevronDown,
    Columns3,
    Search,
    SearchX,
    List,
    UserRound,
    X,
} from '@lucide/vue';
import { useMobileViewport } from '@/composables/useMobileViewport';
import { router } from '@inertiajs/vue3';
import { computed, ref, useId, watch } from 'vue';
import {
    features,
    type DataTableFeatures,
} from '@/components/dataTableFeatures';
import DateFilterPicker from '@/components/DateFilterPicker.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Sheet,
    SheetClose,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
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
    rowHref?: (row: TData) => string;
    columnWidths?: Record<string, string>;
    columnAlignments?: Record<string, 'center' | 'right'>;
    filters?: {
        id: string;
        label: string;
        mobileChips?: boolean;
        options?: { value: string; label: string }[];
    }[];
}>();

function openRowWithKeyboard(event: KeyboardEvent, row: TData) {
    if (!props.rowHref || !['Enter', ' '].includes(event.key)) return;
    event.preventDefault();
    router.visit(props.rowHref(row));
}

function openRow(event: MouseEvent, row: TData) {
    if (!props.rowHref || event.defaultPrevented || event.button !== 0) return;
    const interactive =
        event.target instanceof Element
            ? event.target.closest(
                  'a, button, input, select, textarea, label, [role="button"], [role="link"], [contenteditable], [tabindex]',
              )
            : null;
    const rowElement = event.currentTarget;
    if (
        rowElement instanceof Element &&
        interactive &&
        interactive !== rowElement &&
        rowElement.contains(interactive)
    )
        return;
    if (window.getSelection()?.toString()) return;

    const href = props.rowHref(row);
    if (event.metaKey || event.ctrlKey) {
        window.open(href, '_blank', 'noopener');
        return;
    }
    router.visit(href);
}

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

const isMobile = useMobileViewport();
const filtersExpanded = ref(false);
const filtersId = useId();
const toolbarControlClass =
    'h-11 rounded-md border-border bg-background text-base font-normal shadow-xs md:h-10 md:text-sm [&_svg]:text-muted-foreground';
const mobileChipFilters = computed(() =>
    isMobile.value
        ? (props.filters ?? []).filter(
              (filter) => filter.mobileChips && filter.options,
          )
        : [],
);
const additionalFilters = computed(() =>
    (props.filters ?? []).filter(
        (filter) => !filter.mobileChips || !filter.options,
    ),
);
const visibleFilters = computed(() =>
    isMobile.value ? additionalFilters.value : props.filters,
);

const hasActiveFilters = computed(
    () =>
        Boolean(table.atoms.globalFilter.get()) ||
        table.atoms.columnFilters.get().length > 0,
);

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
            <div class="flex w-full min-w-0 items-center gap-2 md:w-auto">
                <div
                    class="relative flex h-11 min-w-0 flex-1 items-center rounded-full border border-border bg-background transition-shadow focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50 md:h-10 md:w-56"
                >
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <Input
                        type="search"
                        class="h-full min-w-0 flex-1 rounded-full border-0 bg-transparent pl-9 shadow-none focus-visible:ring-0"
                        :aria-label="searchLabel"
                        :placeholder="searchLabel"
                        :model-value="
                            String(table.atoms.globalFilter.get() ?? '')
                        "
                        @update:model-value="
                            table.setGlobalFilter(String($event))
                        "
                    />
                    <Button
                        v-if="additionalFilters.length"
                        type="button"
                        variant="ghost"
                        size="sm"
                        class="mr-1 h-9 rounded-full px-2.5 text-xs text-muted-foreground md:hidden"
                        :aria-expanded="filtersExpanded"
                        :aria-controls="filtersId"
                        @click="filtersExpanded = !filtersExpanded"
                    >
                        Filtros
                        <span v-if="table.atoms.columnFilters.get().length">
                            ({{ table.atoms.columnFilters.get().length }})
                        </span>
                        <ChevronDown
                            class="ml-auto"
                            :class="{ 'rotate-180': filtersExpanded }"
                            aria-hidden="true"
                        />
                    </Button>
                </div>
                <Button
                    v-if="hasActiveFilters"
                    type="button"
                    variant="outline"
                    size="icon"
                    class="w-11 md:w-10"
                    :class="toolbarControlClass"
                    aria-label="Limpiar filtros"
                    title="Limpiar filtros"
                    @click="reset"
                >
                    <X aria-hidden="true" />
                </Button>
            </div>
            <div
                v-for="filter in mobileChipFilters"
                :key="filter.id"
                class="grid w-full min-w-0 gap-2"
                role="group"
                :aria-label="filter.label"
            >
                <div
                    class="flex [scrollbar-width:none] gap-2 overflow-x-auto py-1 [&::-webkit-scrollbar]:hidden"
                >
                    <Button
                        v-for="option in [
                            { value: '', label: 'Todos' },
                            ...(filter.options ?? []),
                        ]"
                        :key="option.value"
                        type="button"
                        :variant="
                            (table.getColumn(filter.id)?.getFilterValue() ??
                                '') === option.value
                                ? 'default'
                                : 'outline'
                        "
                        :aria-pressed="
                            (table.getColumn(filter.id)?.getFilterValue() ??
                                '') === option.value
                        "
                        size="sm"
                        class="h-8 shrink-0 rounded-full border-border px-3 text-xs"
                        @click="
                            table
                                .getColumn(filter.id)
                                ?.setFilterValue(option.value || undefined)
                        "
                    >
                        {{ option.label }}
                    </Button>
                </div>
            </div>
            <div
                :id="filtersId"
                class="w-full min-w-0 gap-2 md:contents"
                :class="filtersExpanded ? 'grid' : 'hidden'"
            >
                <template v-for="filter in visibleFilters" :key="filter.id">
                    <Sheet v-if="isMobile && filter.options">
                        <SheetTrigger as-child>
                            <Button
                                type="button"
                                variant="outline"
                                class="w-full justify-start"
                                :class="toolbarControlClass"
                            >
                                <UserRound aria-hidden="true" />
                                <span class="truncate">
                                    {{ filter.label }} ·
                                    {{
                                        table
                                            .getColumn(filter.id)
                                            ?.getFilterValue() ?? 'Todos'
                                    }}
                                </span>
                                <ChevronDown
                                    class="ml-auto"
                                    aria-hidden="true"
                                />
                            </Button>
                        </SheetTrigger>
                        <SheetContent
                            side="bottom"
                            class="max-h-[85svh] gap-0 overflow-y-auto rounded-t-xl pb-[env(safe-area-inset-bottom)]"
                        >
                            <SheetHeader>
                                <SheetTitle>{{ filter.label }}</SheetTitle>
                                <SheetDescription
                                    >Selecciona una opción para filtrar la
                                    lista.</SheetDescription
                                >
                            </SheetHeader>
                            <div class="grid gap-1 px-4 pb-4">
                                <SheetClose
                                    v-for="option in [
                                        { value: '', label: 'Todos' },
                                        ...filter.options,
                                    ]"
                                    :key="option.value"
                                    as-child
                                >
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        class="h-auto min-h-11 w-full justify-start text-left whitespace-normal"
                                        :aria-pressed="
                                            (table
                                                .getColumn(filter.id)
                                                ?.getFilterValue() ?? '') ===
                                            option.value
                                        "
                                        @click="
                                            table
                                                .getColumn(filter.id)
                                                ?.setFilterValue(
                                                    option.value || undefined,
                                                )
                                        "
                                    >
                                        {{ option.label }}
                                        <Check
                                            v-if="
                                                (table
                                                    .getColumn(filter.id)
                                                    ?.getFilterValue() ??
                                                    '') === option.value
                                            "
                                            class="ml-auto"
                                            aria-hidden="true"
                                        />
                                    </Button>
                                </SheetClose>
                            </div>
                        </SheetContent>
                    </Sheet>
                    <Select
                        v-else-if="filter.options"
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
                            class="max-w-full data-[size=default]:h-11 md:data-[size=default]:h-10"
                            :class="toolbarControlClass"
                        >
                            <UserRound
                                v-if="!filter.mobileChips"
                                aria-hidden="true"
                            />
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
                    <DateFilterPicker
                        v-else
                        :label="filter.label"
                        :trigger-class="toolbarControlClass"
                        :model-value="
                            String(
                                table.getColumn(filter.id)?.getFilterValue() ??
                                    '',
                            )
                        "
                        @update:model-value="
                            table
                                .getColumn(filter.id)
                                ?.setFilterValue($event || undefined)
                        "
                    />
                </template>
            </div>
            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <Button
                        type="button"
                        variant="outline"
                        :class="[
                            toolbarControlClass,
                            $slots.mobile
                                ? 'ml-auto hidden md:inline-flex'
                                : 'ml-auto',
                        ]"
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
                            :class="{ 'cursor-pointer': rowHref }"
                            :tabindex="rowHref ? 0 : undefined"
                            @click="openRow($event, row.original)"
                            @keydown.self="
                                openRowWithKeyboard($event, row.original)
                            "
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
                class="md:hidden [&>ul]:grid [&>ul]:gap-2"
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
                        class="min-h-11 w-full"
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
        <Empty v-else class="border border-dashed border-border">
            <EmptyHeader role="status">
                <EmptyMedia variant="icon">
                    <SearchX v-if="data.length" aria-hidden="true" />
                    <List v-else aria-hidden="true" />
                </EmptyMedia>
                <EmptyTitle>
                    {{
                        data.length
                            ? 'No hay resultados para estos filtros'
                            : emptyMessage
                    }}
                </EmptyTitle>
                <EmptyDescription v-if="data.length">
                    Cambia la búsqueda o limpia los filtros para volver a ver
                    los registros.
                </EmptyDescription>
            </EmptyHeader>
            <EmptyContent v-if="data.length && hasActiveFilters">
                <Button
                    type="button"
                    variant="outline"
                    class="w-full md:w-auto"
                    :class="toolbarControlClass"
                    @click="reset"
                >
                    Limpiar filtros
                </Button>
            </EmptyContent>
        </Empty>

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
