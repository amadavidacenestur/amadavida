<script setup lang="ts">
import { Search, X } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { categoryLabels } from '@/types/clinicalActivity';
import {
    ageGroupLabels,
    areaLabels,
    difficultyLabels,
    modalityLabels,
    type CatalogFacet,
    type CatalogQuery,
} from './catalogTypes';
import DataTableFacetedFilter from './DataTableFacetedFilter.vue';

defineProps<{
    filters: CatalogQuery;
    counts: Record<CatalogFacet, Map<string, number>>;
}>();
const emit = defineEmits<{
    filter: [value: Partial<CatalogQuery>];
    clear: [];
}>();
const search = defineModel<string>({ required: true });
const facets = [
    { id: 'area', label: 'Área', options: areaLabels },
    { id: 'category', label: 'Categoría', options: categoryLabels },
    { id: 'difficulty', label: 'Nivel', options: difficultyLabels },
    { id: 'modalities', label: 'Modalidad', options: modalityLabels },
    { id: 'age_groups', label: 'Edades', options: ageGroupLabels },
] as const;
</script>

<template>
    <div class="grid min-w-0 gap-3">
        <Tabs
            :model-value="filters.scope ?? 'all'"
            @update:model-value="
                emit('filter', {
                    scope:
                        $event === 'system' || $event === 'custom'
                            ? $event
                            : undefined,
                })
            "
        >
            <TabsList aria-label="Origen de las actividades">
                <TabsTrigger value="all">Todas</TabsTrigger>
                <TabsTrigger value="system">Catálogo estándar</TabsTrigger>
                <TabsTrigger value="custom">Mis actividades</TabsTrigger>
            </TabsList>
        </Tabs>
        <div class="flex flex-wrap items-center gap-2">
            <div class="relative w-full md:w-64">
                <Search
                    class="pointer-events-none absolute inset-s-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                    aria-hidden="true"
                />
                <Input
                    v-model="search"
                    type="search"
                    aria-label="Buscar actividades"
                    placeholder="Título, código o etiqueta"
                    maxlength="120"
                    class="rounded-full ps-9"
                />
            </div>
            <DataTableFacetedFilter
                v-for="facet in facets"
                :key="facet.id"
                :label="facet.label"
                :options="facet.options"
                :counts="counts[facet.id]"
                :model-value="filters[facet.id] ?? []"
                @update:model-value="emit('filter', { [facet.id]: $event })"
            />
            <Button
                v-if="
                    search ||
                    filters.scope ||
                    facets.some((facet) => filters[facet.id]?.length)
                "
                type="button"
                variant="ghost"
                size="icon"
                aria-label="Limpiar filtros"
                @click="emit('clear')"
            >
                <X aria-hidden="true" />
            </Button>
            <slot />
        </div>
    </div>
</template>
