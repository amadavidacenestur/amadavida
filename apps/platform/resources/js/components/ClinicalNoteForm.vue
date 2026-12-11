<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { PenLine } from '@lucide/vue';
import { ref } from 'vue';
import DateFilterPicker from '@/components/DateFilterPicker.vue';
import InputError from '@/components/InputError.vue';
import PaymentSheetContent from '@/components/PaymentSheetContent.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Sheet } from '@/components/ui/sheet';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { describeCompactMoment, todayInQuito } from '@/lib/localDate';

const props = withDefaults(
    defineProps<{
        patientName: string;
        saveUrl: string;
        appointmentId?: number;
        iconOnly?: boolean;
        fill?: boolean;
        sessions?: { id: number; date: string }[];
    }>(),
    { sessions: () => [] },
);

const addingNote = ref(false);
const note = useForm({
    appointment_id: props.appointmentId ? String(props.appointmentId) : '',
    session_date: todayInQuito(),
    content: '',
});
const noteFields = {
    appointment_id: 'Cita',
    session_date: 'Fecha de sesión',
    content: 'Nota de evolución',
};

function openNote() {
    note.resetAndClearErrors();
    note.session_date = todayInQuito();
    addingNote.value = true;
}

function saveNote() {
    note.post(props.saveUrl, {
        preserveScroll: true,
        onSuccess: () => {
            addingNote.value = false;
        },
    });
}
</script>

<template>
    <TooltipProvider v-if="iconOnly">
        <Tooltip>
            <TooltipTrigger as-child>
                <Button
                    type="button"
                    size="icon"
                    variant="outline"
                    :aria-label="`Registrar evolución · ${patientName}`"
                    @click.stop="openNote"
                >
                    <PenLine aria-hidden="true" />
                </Button>
            </TooltipTrigger>
            <TooltipContent>Registrar evolución</TooltipContent>
        </Tooltip>
    </TooltipProvider>
    <Button
        v-else
        type="button"
        :class="
            fill
                ? 'h-full min-h-14 w-full flex-col gap-1 whitespace-normal'
                : 'min-h-11 w-full sm:w-fit'
        "
        @click="openNote"
    >
        <PenLine aria-hidden="true" /> Registrar evolución
    </Button>
    <Sheet v-model:open="addingNote">
        <PaymentSheetContent
            title="Registrar nota de evolución"
            :description="patientName"
        >
            <form novalidate class="grid gap-4" @submit.prevent="saveNote">
                <div
                    v-if="!appointmentId && sessions.length"
                    class="grid gap-2"
                >
                    <Label for="clinical-session">{{
                        noteFields.appointment_id
                    }}</Label>
                    <select
                        id="clinical-session"
                        v-model="note.appointment_id"
                        class="min-h-11 rounded-md border border-input bg-background px-3"
                    >
                        <option value="">Sin cita vinculada</option>
                        <option
                            v-for="session in sessions"
                            :key="session.id"
                            :value="String(session.id)"
                        >
                            {{ describeCompactMoment(session.date) }}
                        </option>
                    </select>
                    <InputError :message="note.errors.appointment_id" />
                </div>
                <div v-if="!note.appointment_id" class="grid gap-2">
                    <Label for="clinical-note-date">{{
                        noteFields.session_date
                    }}</Label>
                    <DateFilterPicker
                        v-model="note.session_date"
                        trigger-id="clinical-note-date"
                        label="Fecha de sesión"
                        title="Fecha de sesión"
                        :show-label="false"
                        disable-future
                    />
                    <InputError :message="note.errors.session_date" />
                </div>
                <div class="grid gap-2">
                    <Label for="clinical-note">{{ noteFields.content }}</Label>
                    <textarea
                        id="clinical-note"
                        v-model="note.content"
                        rows="7"
                        class="rounded-md border border-input bg-background p-3 text-sm"
                    />
                    <InputError :message="note.errors.content" />
                </div>
                <Button
                    type="submit"
                    class="min-h-11"
                    :disabled="note.processing"
                    >Guardar nota</Button
                >
            </form>
        </PaymentSheetContent>
    </Sheet>
</template>
