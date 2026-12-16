<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { useMobileViewport } from '@/composables/useMobileViewport';
import { storeProtocol } from '@/routes/therapeuticActivityCatalog';
import { categoryLabels } from '@/types/clinicalActivity';
import { areaLabels, type CatalogEntry } from './catalogTypes';

const props = defineProps<{ entries: CatalogEntry[] }>();
const emit = defineEmits<{ close: [] }>();
const mobile = useMobileViewport();
const form = useForm({
    name: '',
    description: '',
    area: props.entries[0]?.area ?? '',
    category: props.entries[0]?.categorySlug ?? '',
    items: props.entries.map((entry, index) => ({
        template_id: entry.id,
        suggested_week: index + 1,
    })),
});
function save() {
    form.post(storeProtocol.url(), {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
}
</script>

<template>
    <Sheet :open="true" @update:open="!$event && emit('close')">
        <SheetContent
            :side="mobile ? 'bottom' : 'right'"
            class="max-h-[100dvh] w-full md:max-w-xl"
        >
            <SheetHeader>
                <SheetTitle>Guardar como protocolo</SheetTitle>
                <SheetDescription
                    >Define cómo se agruparán estas actividades y en qué semana
                    se asignará cada una.</SheetDescription
                >
            </SheetHeader>
            <form
                novalidate
                class="grid min-h-0 gap-4 overflow-y-auto px-4 pb-[max(1.25rem,env(safe-area-inset-bottom))]"
                @submit.prevent="save"
            >
                <div class="grid gap-2">
                    <Label for="protocol-name">Nombre</Label>
                    <Input id="protocol-name" v-model="form.name" />
                    <InputError :message="form.errors.name" />
                </div>
                <div class="grid gap-2">
                    <Label for="protocol-description">Descripción</Label>
                    <Input
                        id="protocol-description"
                        v-model="form.description"
                    />
                    <InputError :message="form.errors.description" />
                </div>
                <div class="grid gap-2">
                    <Label for="protocol-area">Área</Label>
                    <Select v-model="form.area">
                        <SelectTrigger id="protocol-area" class="w-full"
                            ><SelectValue placeholder="Seleccionar"
                        /></SelectTrigger>
                        <SelectContent
                            ><SelectItem
                                v-for="(label, key) in areaLabels"
                                :key="key"
                                :value="key"
                                >{{ label }}</SelectItem
                            ></SelectContent
                        >
                    </Select>
                    <InputError :message="form.errors.area" />
                </div>
                <div class="grid gap-2">
                    <Label for="protocol-category">Categoría</Label>
                    <Select v-model="form.category">
                        <SelectTrigger id="protocol-category" class="w-full"
                            ><SelectValue placeholder="Seleccionar"
                        /></SelectTrigger>
                        <SelectContent
                            ><SelectItem
                                v-for="(label, key) in categoryLabels"
                                :key="key"
                                :value="key"
                                >{{ label }}</SelectItem
                            ></SelectContent
                        >
                    </Select>
                    <InputError :message="form.errors.category" />
                </div>
                <fieldset class="grid gap-2">
                    <legend class="mb-2 text-sm font-medium">
                        Actividades y semana
                    </legend>
                    <div
                        v-for="(entry, index) in form.items"
                        :key="entry.template_id"
                        class="grid grid-cols-[1fr_5rem] items-center gap-2 border-b py-2 text-sm"
                    >
                        <Label :for="`protocol-week-${entry.template_id}`">{{
                            entries[index]?.title
                        }}</Label>
                        <Input
                            :id="`protocol-week-${entry.template_id}`"
                            v-model.number="entry.suggested_week"
                            type="number"
                            min="1"
                            max="52"
                            :aria-label="`Semana para ${entries[index]?.title}`"
                        />
                        <InputError
                            :message="
                                form.errors[`items.${index}.suggested_week`]
                            "
                            class="col-span-2"
                        />
                    </div>
                    <InputError :message="form.errors.items" />
                </fieldset>
                <Button
                    type="submit"
                    class="min-h-11 w-full"
                    :disabled="form.processing"
                    >Guardar protocolo</Button
                >
            </form>
        </SheetContent>
    </Sheet>
</template>
