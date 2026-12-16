<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { useMobileViewport } from '@/composables/useMobileViewport';
import { destroy } from '@/routes/therapeuticActivityCatalog';

const props = defineProps<{ activity: { id: number; title: string } }>();
const emit = defineEmits<{ close: []; archived: [] }>();
const mobile = useMobileViewport();
const form = useForm({});
function remove() {
    form.delete(destroy.url(props.activity.id), {
        preserveScroll: true,
        onSuccess: () => emit('archived'),
    });
}
</script>

<template>
    <Sheet
        :open="true"
        @update:open="!$event && !form.processing && emit('close')"
    >
        <SheetContent :side="mobile ? 'bottom' : 'right'">
            <SheetHeader>
                <SheetTitle>Eliminar del catálogo</SheetTitle>
                <SheetDescription
                    >Se retirará «{{ activity.title }}» de futuras asignaciones.
                    El historial y las actividades ya asignadas se
                    conservarán.</SheetDescription
                >
            </SheetHeader>
            <div class="grid gap-2 px-4 pb-4 sm:grid-cols-2">
                <Button
                    variant="outline"
                    :disabled="form.processing"
                    @click="emit('close')"
                    >Cancelar</Button
                >
                <Button
                    variant="destructive"
                    :disabled="form.processing"
                    @click="remove"
                    >Eliminar actividad</Button
                >
            </div>
        </SheetContent>
    </Sheet>
</template>
