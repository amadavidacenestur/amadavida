<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { parseDate } from '@internationalized/date';
import { computed, reactive, ref, useId } from 'vue';
import ActivityAttachmentField from '@/components/ActivityAttachmentField.vue';
import ActivityRichText from '@/components/ActivityRichText.vue';
import DateFilterPicker from '@/components/DateFilterPicker.vue';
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
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Textarea } from '@/components/ui/textarea';
import { store, storeBatch } from '@/routes/therapeuticActivities';
import {
    categoryLabel,
    type ActivityProtocol,
    type AssignmentTemplate,
} from '@/types/clinicalActivity';

const props = defineProps<{
    patientId: number | null;
    templates: AssignmentTemplate[];
    protocols: ActivityProtocol[];
    initialSelection: number[];
    initialMode: 'individual' | 'selection';
    initialTemplateId: number | null;
}>();

type Schedule = {
    starts_on: string;
    due_on: string;
    frequency: string;
    assignment_notes: string;
};
type Entry = {
    id: number;
    title: string;
    week?: number;
    instructions?: string | null;
    frequency?: string | null;
};
const emptySchedule = (): Schedule => ({
    starts_on: '',
    due_on: '',
    frequency: '',
    assignment_notes: '',
});
const id = useId();
const mode = ref<'individual' | 'selection' | 'category' | 'protocol'>(
    props.initialMode,
);
const search = ref('');
const selectedIds = ref(
    props.initialSelection.filter((id) =>
        props.templates.some((entry) => entry.id === id),
    ),
);
const categoryIds = ref<number[]>([]);
const form = useForm({
    ...emptySchedule(),
    template_id: String(props.initialTemplateId ?? ''),
    template_ids: [] as number[],
    category: '',
    batch_id: '',
    title: '',
    instructions: '',
    save_template: false,
    attachments: [] as File[],
    overrides: [] as (Schedule & { id: number })[],
});
const drafts = reactive<Record<string, Schedule>>({});
const selected = computed(() =>
    props.templates.find((entry) => String(entry.id) === form.template_id),
);
const protocol = computed(() =>
    props.protocols.find((entry) => String(entry.id) === form.batch_id),
);
const categories = computed(() => [
    ...new Set(
        props.templates.flatMap((entry) =>
            entry.categorySlug ? [entry.categorySlug] : [],
        ),
    ),
]);
const categoryChoices = computed(() =>
    props.templates.filter((entry) => entry.categorySlug === form.category),
);
const choices = computed(() => {
    const needle = search.value.trim().toLocaleLowerCase('es');
    return props.templates.filter((entry) =>
        `${entry.title} ${categoryLabel(entry.category)}`
            .toLocaleLowerCase('es')
            .includes(needle),
    );
});
const entries = computed<Entry[]>(() => {
    if (mode.value === 'protocol') return protocol.value?.items ?? [];
    if (mode.value === 'category')
        return categoryChoices.value.filter((entry) =>
            categoryIds.value.includes(entry.id),
        );
    if (mode.value === 'selection')
        return props.templates.filter((entry) =>
            selectedIds.value.includes(entry.id),
        );
    return [];
});
const count = computed(() =>
    mode.value === 'individual' ? 1 : entries.value.length,
);

function toggle(ids: number[], entry: number, checked: boolean) {
    form.clearErrors();
    if (!checked) return ids.filter((id) => id !== entry);
    return ids.length < 250 && !ids.includes(entry) ? [...ids, entry] : ids;
}

function selectCategory(value: unknown) {
    form.category = typeof value === 'string' ? value : '';
    categoryIds.value = categoryChoices.value
        .slice(0, 250)
        .map((entry) => entry.id);
    form.clearErrors();
}

function draftKey(entry: Entry) {
    return `${mode.value === 'protocol' ? 'protocol' : 'template'}-${entry.id}`;
}

function draft(entry: Entry) {
    return drafts[draftKey(entry)] ?? emptySchedule();
}

function updateDraft(entry: Entry, field: keyof Schedule, value: string) {
    drafts[draftKey(entry)] = { ...draft(entry), [field]: value };
}

function defaultDate(entry: Entry, field: 'starts_on' | 'due_on') {
    if (!entry.week || !form.starts_on) return form[field];
    const start = parseDate(form.starts_on).add({ weeks: entry.week - 1 });
    if (field === 'starts_on') return start.toString();
    const override = draft(entry).starts_on;
    return (override ? parseDate(override) : start).add({ days: 6 }).toString();
}

function submit() {
    if (!props.patientId || !count.value || form.processing) return;
    const options = { preserveScroll: true };
    if (mode.value === 'individual') {
        form.transform(
            ({
                template_id,
                title,
                instructions,
                save_template,
                attachments,
                starts_on,
                due_on,
                frequency,
                assignment_notes,
            }) => ({
                template_id,
                title,
                instructions,
                save_template,
                attachments,
                starts_on,
                due_on,
                frequency,
                assignment_notes,
            }),
        ).post(store.url(props.patientId), options);
        return;
    }

    form.overrides = entries.value.map((entry) => ({
        id: entry.id,
        ...draft(entry),
    }));
    const templateIds = entries.value.map((entry) => entry.id);
    form.transform(
        ({
            starts_on,
            due_on,
            frequency,
            assignment_notes,
            batch_id,
            category,
            overrides,
        }) => ({
            starts_on,
            frequency,
            assignment_notes,
            overrides,
            ...(mode.value === 'protocol'
                ? { mode: 'protocol', batch_id }
                : {
                      due_on,
                      template_ids: templateIds,
                      ...(mode.value === 'category'
                          ? { mode: 'category', category }
                          : {}),
                  }),
        }),
    ).post(storeBatch.url(props.patientId), options);
}
</script>

<template>
    <form
        novalidate
        class="grid w-full gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(18rem,0.65fr)]"
        @submit.prevent="submit"
    >
        <Tabs
            v-model="mode"
            class="grid min-w-0 content-start gap-4"
            @update:model-value="form.clearErrors()"
        >
            <TabsList aria-label="Modo de asignación">
                <TabsTrigger value="individual">Individual</TabsTrigger>
                <TabsTrigger value="selection">Selección</TabsTrigger>
                <TabsTrigger value="category">Categoría</TabsTrigger>
                <TabsTrigger value="protocol">Protocolo</TabsTrigger>
            </TabsList>
            <TabsContent value="individual" class="grid gap-3">
                <Label :for="id + '-activity'">Actividad</Label>
                <Select
                    :model-value="form.template_id || 'new'"
                    @update:model-value="
                        form.template_id =
                            $event === 'new' ? '' : String($event)
                    "
                >
                    <SelectTrigger :id="id + '-activity'" class="w-full"
                        ><SelectValue
                    /></SelectTrigger>
                    <SelectContent>
                        <SelectItem value="new"
                            >Crear actividad puntual</SelectItem
                        >
                        <SelectItem
                            v-for="entry in templates"
                            :key="entry.id"
                            :value="String(entry.id)"
                            >{{ entry.title }}</SelectItem
                        >
                    </SelectContent>
                </Select>
                <InputError :message="form.errors.template_id" />
                <ActivityRichText
                    v-if="selected"
                    :model-value="selected.instructions"
                    label="Instrucciones para el paciente"
                    readonly
                />
                <template v-else>
                    <Label :for="id + '-title'">Título</Label>
                    <Input :id="id + '-title'" v-model="form.title" />
                    <InputError :message="form.errors.title" />
                    <ActivityRichText
                        v-model="form.instructions"
                        label="Instrucciones para el paciente"
                    />
                    <InputError :message="form.errors.instructions" />
                    <Label :for="id + '-save'" class="flex items-center gap-2"
                        ><Checkbox
                            :id="id + '-save'"
                            v-model="form.save_template"
                        />
                        Guardar como plantilla</Label
                    >
                </template>
                <ActivityAttachmentField
                    :id="id + '-attachments'"
                    v-model="form.attachments"
                    label="Material adicional (opcional)"
                    :busy="form.processing"
                    :errors="form.errors"
                />
            </TabsContent>
            <TabsContent value="selection" class="grid gap-3">
                <Label :for="id + '-search'">Buscar actividades</Label>
                <Input
                    :id="id + '-search'"
                    v-model="search"
                    type="search"
                    placeholder="Título o categoría"
                />
                <div
                    class="max-h-72 divide-y overflow-y-auto rounded-md border"
                >
                    <Label
                        v-for="entry in choices"
                        :key="entry.id"
                        class="flex min-h-10 items-center gap-2 px-3"
                    >
                        <Checkbox
                            :model-value="selectedIds.includes(entry.id)"
                            @update:model-value="
                                selectedIds = toggle(
                                    selectedIds,
                                    entry.id,
                                    $event === true,
                                )
                            "
                        />
                        {{ entry.title }}
                    </Label>
                    <p
                        v-if="!choices.length"
                        class="p-3 text-sm text-muted-foreground"
                    >
                        No hay coincidencias
                    </p>
                </div>
                <InputError :message="form.errors.template_ids" />
            </TabsContent>
            <TabsContent value="category" class="grid gap-3">
                <Label :for="id + '-category'">Categoría</Label>
                <Select
                    :model-value="form.category"
                    @update:model-value="selectCategory"
                >
                    <SelectTrigger :id="id + '-category'" class="w-full"
                        ><SelectValue placeholder="Selecciona una categoría"
                    /></SelectTrigger>
                    <SelectContent
                        ><SelectItem
                            v-for="category in categories"
                            :key="category"
                            :value="category"
                            >{{ categoryLabel(category) }}</SelectItem
                        ></SelectContent
                    >
                </Select>
                <div
                    v-if="categoryChoices.length"
                    class="max-h-72 divide-y overflow-y-auto rounded-md border"
                >
                    <Label
                        v-for="entry in categoryChoices"
                        :key="entry.id"
                        class="flex min-h-10 items-center gap-2 px-3"
                    >
                        <Checkbox
                            :model-value="categoryIds.includes(entry.id)"
                            @update:model-value="
                                categoryIds = toggle(
                                    categoryIds,
                                    entry.id,
                                    $event === true,
                                )
                            "
                        />
                        {{ entry.title }}
                    </Label>
                </div>
                <InputError
                    :message="form.errors.category || form.errors.template_ids"
                />
            </TabsContent>
            <TabsContent value="protocol" class="grid gap-3">
                <Label :for="id + '-protocol'">Protocolo</Label>
                <Select v-model="form.batch_id">
                    <SelectTrigger :id="id + '-protocol'" class="w-full"
                        ><SelectValue placeholder="Selecciona un protocolo"
                    /></SelectTrigger>
                    <SelectContent
                        ><SelectItem
                            v-for="entry in protocols"
                            :key="entry.id"
                            :value="String(entry.id)"
                            >{{ entry.name }}</SelectItem
                        ></SelectContent
                    >
                </Select>
                <p v-if="protocol" class="text-sm text-muted-foreground">
                    {{ protocol.description }}
                </p>
                <InputError :message="form.errors.batch_id" />
            </TabsContent>
        </Tabs>

        <section class="grid content-start gap-3 xl:border-s xl:ps-6">
            <slot />
            <h2 class="font-semibold">
                {{
                    mode === 'individual'
                        ? 'Programación e indicaciones'
                        : 'Configuración común'
                }}
            </h2>
            <div class="grid gap-3 sm:grid-cols-2">
                <div class="grid gap-1">
                    <Label :for="id + '-start'">{{
                        mode === 'protocol'
                            ? 'Inicio del protocolo'
                            : 'Fecha de inicio (opcional)'
                    }}</Label>
                    <DateFilterPicker
                        v-model="form.starts_on"
                        label="Fecha de inicio"
                        :trigger-id="id + '-start'"
                        :show-label="false"
                        placeholder="Seleccionar"
                        trigger-class="md:w-full"
                    />
                    <InputError :message="form.errors.starts_on" />
                </div>
                <div v-if="mode !== 'protocol'" class="grid gap-1">
                    <Label :for="id + '-due'"
                        >Fecha de entrega (opcional)</Label
                    >
                    <DateFilterPicker
                        v-model="form.due_on"
                        label="Fecha de entrega"
                        :trigger-id="id + '-due'"
                        :show-label="false"
                        placeholder="Seleccionar"
                        trigger-class="md:w-full"
                    />
                    <InputError :message="form.errors.due_on" />
                </div>
            </div>
            <Label :for="id + '-frequency'">Frecuencia (opcional)</Label>
            <Input
                :id="id + '-frequency'"
                v-model="form.frequency"
                :placeholder="selected?.frequency ?? undefined"
            />
            <InputError :message="form.errors.frequency" />
            <Label :for="id + '-notes'"
                >Indicaciones para el paciente (opcional)</Label
            >
            <Textarea
                :id="id + '-notes'"
                v-model="form.assignment_notes"
                rows="2"
                maxlength="3000"
            />
            <InputError :message="form.errors.assignment_notes" />
        </section>

        <section
            v-if="entries.length"
            class="grid gap-2 border-t pt-4 xl:col-span-2"
        >
            <h2 class="font-semibold">
                Actividades a asignar · {{ entries.length }}
            </h2>
            <InputError :message="form.errors.overrides" />
            <details
                v-for="(entry, index) in entries"
                :key="draftKey(entry)"
                class="border-b py-2"
                :open="
                    Object.keys(form.errors).some((key) =>
                        key.startsWith(`overrides.${index}.`),
                    ) || undefined
                "
            >
                <summary class="cursor-pointer rounded py-2 font-medium">
                    {{ entry.title
                    }}<span
                        v-if="entry.week"
                        class="ms-2 text-sm text-muted-foreground"
                        >Semana {{ entry.week }}</span
                    >
                </summary>
                <div class="grid gap-3 pb-3">
                    <ActivityRichText
                        v-if="entry.instructions"
                        :model-value="entry.instructions"
                        label="Instrucciones de la actividad"
                        readonly
                    />
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div
                            v-for="field in ['starts_on', 'due_on'] as const"
                            :key="field"
                            class="grid gap-1"
                        >
                            <Label :for="`${id}-${entry.id}-${field}`">{{
                                field === 'starts_on' ? 'Inicio' : 'Entrega'
                            }}</Label>
                            <DateFilterPicker
                                :model-value="draft(entry)[field]"
                                label="Fecha"
                                :trigger-id="`${id}-${entry.id}-${field}`"
                                :show-label="false"
                                :placeholder="
                                    defaultDate(entry, field) || 'Seleccionar'
                                "
                                trigger-class="md:w-full"
                                @update:model-value="
                                    updateDraft(entry, field, $event)
                                "
                            />
                            <InputError
                                :message="
                                    form.errors[`overrides.${index}.${field}`]
                                "
                            />
                        </div>
                        <div class="grid gap-1">
                            <Label :for="`${id}-${entry.id}-frequency`"
                                >Frecuencia</Label
                            >
                            <Input
                                :id="`${id}-${entry.id}-frequency`"
                                :model-value="draft(entry).frequency"
                                :placeholder="
                                    form.frequency ||
                                    entry.frequency ||
                                    'Opcional'
                                "
                                @update:model-value="
                                    updateDraft(
                                        entry,
                                        'frequency',
                                        String($event),
                                    )
                                "
                            />
                            <InputError
                                :message="
                                    form.errors[`overrides.${index}.frequency`]
                                "
                            />
                        </div>
                    </div>
                    <Label :for="`${id}-${entry.id}-notes`"
                        >Indicaciones específicas</Label
                    >
                    <Textarea
                        :id="`${id}-${entry.id}-notes`"
                        :model-value="draft(entry).assignment_notes"
                        maxlength="3000"
                        @update:model-value="
                            updateDraft(entry, 'assignment_notes', $event)
                        "
                    />
                    <InputError
                        :message="
                            form.errors[`overrides.${index}.assignment_notes`]
                        "
                    />
                </div>
            </details>
        </section>

        <div
            class="grid gap-2 border-t pt-4 sm:flex sm:justify-end xl:col-span-2"
        >
            <slot name="cancel" />
            <Button
                type="submit"
                class="min-h-11"
                :disabled="!patientId || !count || form.processing"
            >
                {{
                    count > 1
                        ? `Asignar ${count} actividades`
                        : 'Asignar actividad'
                }}
            </Button>
        </div>
    </form>
</template>
