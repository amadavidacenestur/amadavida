<script setup lang="ts">
import { Head, Link, router, setLayoutProps, useForm } from '@inertiajs/vue3';
import { computed, ref, watch, watchEffect } from 'vue';
import InputError from '@/components/InputError.vue';
import ActivityAttachmentField from '@/components/ActivityAttachmentField.vue';
import ActivityAttachments from '@/components/ActivityAttachments.vue';
import ActivityRichText from '@/components/ActivityRichText.vue';
import { Badge } from '@/components/ui/badge';
import { Ellipsis } from '@lucide/vue';
import {
    DropdownMenu,
    DropdownMenuTrigger,
    DropdownMenuContent,
    DropdownMenuItem,
} from '@/components/ui/dropdown-menu';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { describeCompactDate } from '@/lib/localDate';
import {
    assign as assignActivities,
    download,
    duplicate,
    index,
    store,
    update,
} from '@/routes/therapeuticActivityCatalog';

import ClinicalActivityFields from '@/components/ClinicalActivityFields.vue';
import ClinicalActivitySummary from '@/components/ClinicalActivitySummary.vue';
import {
    categoryLabel,
    newClinicalActivity,
    type ClinicalActivity,
} from '@/types/clinicalActivity';

import ArchiveActivitySheet from '@/components/activity-catalog/ArchiveActivitySheet.vue';
import ActivityCatalogTable from '@/components/activity-catalog/ActivityCatalogTable.vue';
import SaveActivityProtocol from '@/components/activity-catalog/SaveActivityProtocol.vue';
import type {
    CatalogEntry,
    CatalogFacets,
    CatalogPagination,
    CatalogQuery,
} from '@/components/activity-catalog/catalogTypes';

const props = defineProps<{
    templates: CatalogEntry[];
    catalogQuery: CatalogQuery;
    facets: CatalogFacets;
    pagination: CatalogPagination;
    selected: {
        id: number;
        title: string;
        instructions: string;
        version: number;
        current: boolean;
        editable: boolean;
        deletable: boolean;
        duplicable: boolean;
        scope: 'system' | 'custom';
        clinical: ClinicalActivity | null;
        createdOn: string | null;
        category: string | null;
        attachments: { id: number; name: string }[];
    } | null;
    canAssign: boolean;
    creating: boolean;
    editing: boolean;
    versions: { id: number; version: number }[];
}>();
const title = 'Catálogo de actividades';
const batchLink = computed(() =>
    assignActivities({ query: { ...props.catalogQuery, batch: 1 } }),
);
const protocolSelection = ref<CatalogEntry[]>([]);
const archiving = ref(false);

function openAssignment(ids: number[]) {
    router.get(
        assignActivities.url(),
        {
            ...props.catalogQuery,
            ...(ids.length === 1 ? { activity: ids[0] } : { selection: ids }),
        },
        { preserveState: true, preserveScroll: true },
    );
}

const creation = useForm({
    title: '',
    clinical: newClinicalActivity(),
    attachments: [] as File[],
    retained_file_ids: [] as number[],
});
const formOpen = computed(() => props.creating || props.editing);
const catalogAttachments = computed(() => {
    const template = props.selected;
    return template
        ? template.attachments.map((file) => ({
              name: file.name,
              href: download.url({ template: template.id, file: file.id }),
          }))
        : [];
});
const retainedAttachments = computed(() =>
    (props.selected?.attachments ?? []).filter((file) =>
        creation.retained_file_ids.includes(file.id),
    ),
);

function removeExistingFile(index: number) {
    const file = retainedAttachments.value[index];
    if (file)
        creation.retained_file_ids = creation.retained_file_ids.filter(
            (id) => id !== file.id,
        );
}

const heading = computed(() => {
    if (props.creating) return 'Nueva actividad';
    if (props.editing) return 'Editar actividad';
    return props.selected?.title ?? title;
});
watchEffect(() => {
    const breadcrumbs = [{ title, href: index({ query: props.catalogQuery }) }];
    if (props.creating)
        breadcrumbs.push({
            title: heading.value,
            href: index({ query: { new: 1 } }),
        });
    else if (props.selected) {
        const detail = index({ query: { template: props.selected.id } });
        breadcrumbs.push({ title: props.selected.title, href: detail });
        if (props.editing)
            breadcrumbs.push({
                title: heading.value,
                href: index({
                    query: {
                        template: props.selected.id,
                        edit: 1,
                    },
                }),
            });
    }

    setLayoutProps({
        breadcrumbs,
        actionLink: formOpen.value
            ? null
            : props.selected
              ? props.selected.current && props.selected.editable
                  ? {
                        title: 'Editar actividad',
                        href: index({
                            query: { template: props.selected.id, edit: 1 },
                        }),
                    }
                  : null
              : {
                    title: 'Nueva actividad',
                    href: index({ query: { new: 1 } }),
                },
    });
});

watch(
    [() => props.editing, () => props.selected?.id],
    ([editing]) => {
        creation.resetAndClearErrors();
        const template = props.selected;
        if (!editing || !template) return;
        creation.title = template.title;
        if (template.clinical) {
            const {
                code: _code,
                scope: _scope,
                title: _title,
                ...clinical
            } = template.clinical;
            creation.clinical = structuredClone({
                ...clinical,
                tags: [...clinical.tags],
                modalities: [...clinical.modalities],
                age_groups: [...clinical.age_groups],
                materials: [...clinical.materials],
                patient_instructions: [...clinical.patient_instructions],
            });
        } else {
            creation.clinical.patient_instructions = [
                template.instructions.replace(/^\[markdown-v1\]\r?\n/, ''),
            ];
        }
        creation.retained_file_ids = template.attachments.map(
            (file) => file.id,
        );
    },
    { immediate: true },
);

function save() {
    creation.transform(({ clinical, ...form }) => ({
        ...form,
        ...clinical,
        scope: props.canAssign ? 'custom' : 'system',
        tags: clinical.tags.map((entry) => entry.trim()).filter(Boolean),
        materials: clinical.materials
            .map((entry) => entry.trim())
            .filter(Boolean),
        ...(props.editing ? { _method: 'PATCH' } : {}),
    }));
    const options = {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => creation.resetAndClearErrors(),
    };
    if (props.editing && props.selected) {
        creation.post(update.url(props.selected.id), options);
        return;
    }

    creation.post(store.url(), options);
}
</script>

<template>
    <Head :title="heading" />
    <section
        v-if="!formOpen && !selected"
        class="grid w-full min-w-0 gap-4 p-4 sm:p-6"
    >
        <h1 class="sr-only">{{ title }}</h1>
        <div v-if="canAssign && templates.length" class="flex justify-end">
            <Button
                as-child
                variant="outline"
                class="min-h-11 w-full sm:w-auto"
            >
                <Link :href="batchLink">Asignar actividades</Link>
            </Button>
        </div>
        <ActivityCatalogTable
            :entries="templates"
            :filters="catalogQuery"
            :facets="facets"
            :pagination="pagination"
            :can-assign="canAssign"
            @assign="openAssignment"
            @protocol="protocolSelection = $event"
        />
    </section>

    <section v-if="formOpen" class="grid w-full min-w-0 gap-6 p-4 sm:p-6">
        <h1 class="text-xl font-semibold">{{ heading }}</h1>
        <p v-if="editing" class="text-sm text-muted-foreground">
            La nueva versión se usará en futuras asignaciones.
        </p>
        <form novalidate class="grid gap-4" @submit.prevent="save">
            <div class="grid gap-2">
                <Label for="catalog-title">Título</Label>
                <Input
                    id="catalog-title"
                    v-model="creation.title"
                    placeholder="Técnica o acción clínica y foco terapéutico"
                />
                <InputError :message="creation.errors.title" />
            </div>
            <ClinicalActivityFields
                v-model="creation.clinical"
                :errors="creation.errors"
                :locked-area="Boolean(editing && selected?.clinical)"
            />
            <div
                v-if="editing && retainedAttachments.length"
                class="grid gap-2"
            >
                <p class="text-sm font-medium">Adjuntos que se conservarán</p>
                <ActivityAttachments
                    :entries="retainedAttachments"
                    :busy="creation.processing"
                    removable
                    @remove="removeExistingFile"
                />
            </div>
            <InputError
                :message="
                    (creation.errors as Record<string, string | undefined>)
                        .version
                "
            />
            <InputError :message="creation.errors.retained_file_ids" />
            <ActivityAttachmentField
                id="catalog-attachments"
                v-model="creation.attachments"
                label="Material adjunto (opcional)"
                :errors="creation.errors"
                :busy="creation.processing"
            />
            <Button
                type="submit"
                class="min-h-11"
                :disabled="creation.processing"
                >{{
                    editing ? 'Guardar nueva versión' : 'Guardar actividad'
                }}</Button
            >
        </form>
    </section>

    <section v-else-if="selected" class="grid w-full min-w-0 gap-6 p-4 sm:p-6">
        <header class="grid gap-2 border-b pb-5">
            <div class="flex items-start justify-between gap-2">
                <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">
                    {{ selected.title }}
                </h1>
                <DropdownMenu
                    v-if="
                        selected.current &&
                        (selected.duplicable || selected.deletable)
                    "
                >
                    <DropdownMenuTrigger as-child>
                        <Button
                            size="icon"
                            variant="outline"
                            aria-label="Acciones de la actividad"
                            ><Ellipsis aria-hidden="true"
                        /></Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                        <DropdownMenuItem
                            v-if="selected.duplicable"
                            @select="router.post(duplicate.url(selected.id))"
                            >Duplicar y personalizar</DropdownMenuItem
                        >
                        <DropdownMenuItem
                            v-if="selected.deletable"
                            variant="destructive"
                            @select="archiving = true"
                            >Eliminar</DropdownMenuItem
                        >
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>
            <div class="flex flex-wrap gap-2">
                <Badge variant="secondary"
                    >Versión {{ selected.version
                    }}{{ selected.current ? ' · Vigente' : '' }}</Badge
                >
                <Badge v-if="selected.category" variant="outline">{{
                    categoryLabel(selected.category)
                }}</Badge>
            </div>
        </header>
        <div
            class="grid min-w-0 gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(16rem,1fr)] lg:items-start"
        >
            <section
                class="grid min-w-0 gap-4"
                aria-labelledby="catalog-instructions-heading"
            >
                <h2 id="catalog-instructions-heading" class="sr-only">
                    Ficha de la actividad
                </h2>
                <Tabs
                    :default-value="selected.clinical ? 'clinical' : 'patient'"
                    class="grid gap-4"
                >
                    <TabsList aria-label="Ficha de la actividad">
                        <TabsTrigger v-if="selected.clinical" value="clinical"
                            >Guía clínica</TabsTrigger
                        >
                        <TabsTrigger value="patient"
                            >Instrucciones para el paciente</TabsTrigger
                        >
                    </TabsList>
                    <TabsContent v-if="selected.clinical" value="clinical">
                        <ClinicalActivitySummary
                            :activity="selected.clinical"
                        />
                    </TabsContent>
                    <TabsContent value="patient">
                        <ActivityRichText
                            :model-value="selected.instructions"
                            label="Instrucciones para el paciente"
                            readonly
                        />
                    </TabsContent>
                </Tabs>
                <template v-if="catalogAttachments.length">
                    <h2 class="text-lg font-semibold">Material adjunto</h2>
                    <ActivityAttachments :entries="catalogAttachments" />
                </template>
            </section>
            <aside
                class="grid min-w-0 gap-5 border-t pt-5 lg:border-s lg:border-t-0 lg:ps-6 lg:pt-0"
            >
                <dl v-if="selected.createdOn" class="grid gap-1 text-sm">
                    <dt class="font-medium">Fecha de esta versión</dt>
                    <dd class="text-muted-foreground">
                        {{ describeCompactDate(selected.createdOn) }}
                    </dd>
                </dl>
                <Button
                    v-if="canAssign && selected.current"
                    as-child
                    class="min-h-11 w-full"
                >
                    <Link
                        :href="
                            assignActivities({
                                query: {
                                    ...catalogQuery,
                                    activity: selected.id,
                                    from_template: selected.id,
                                },
                            })
                        "
                        >Asignar actividad</Link
                    >
                </Button>
                <nav
                    v-if="versions.length > 1"
                    aria-label="Versiones de la actividad"
                    class="grid gap-2 border-t pt-4"
                >
                    <h2 class="text-lg font-semibold">
                        Historial de versiones
                    </h2>
                    <div class="flex flex-wrap gap-2">
                        <Button
                            v-for="version in versions"
                            :key="version.id"
                            as-child
                            :variant="
                                version.id === selected.id
                                    ? 'secondary'
                                    : 'outline'
                            "
                        >
                            <Link
                                :href="
                                    index({ query: { template: version.id } })
                                "
                                :aria-current="
                                    version.id === selected.id
                                        ? 'page'
                                        : undefined
                                "
                            >
                                Versión {{ version.version }}
                            </Link>
                        </Button>
                    </div>
                </nav>
            </aside>
        </div>
    </section>
    <SaveActivityProtocol
        v-if="protocolSelection.length"
        :entries="protocolSelection"
        @close="protocolSelection = []"
    />
    <ArchiveActivitySheet
        v-if="archiving && selected"
        :activity="selected"
        @close="archiving = false"
        @archived="
            archiving = false;
            router.visit(index({ query: catalogQuery }), {
                preserveScroll: true,
            });
        "
    />
</template>
