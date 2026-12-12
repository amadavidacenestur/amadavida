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
        sessionOutcome?: boolean;
        existingEvolution?: boolean;
        attendanceAlreadyRecorded?: boolean;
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
    attendance: 'attended' as 'attended' | 'not_attended',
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
    note.submit(props.sessionOutcome ? 'patch' : 'post', props.saveUrl, {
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
        <PenLine aria-hidden="true" />
        {{ sessionOutcome ? 'Cerrar sesión' : 'Registrar evolución' }}
    </Button>
    <Sheet v-model:open="addingNote">
        <PaymentSheetContent
            :title="
                sessionOutcome ? 'Cerrar sesión' : 'Registrar nota de evolución'
            "
            :description="patientName"
        >
            <form novalidate class="grid gap-4" @submit.prevent="saveNote">
                <fieldset
                    v-if="
                        sessionOutcome &&
                        !existingEvolution &&
                        !attendanceAlreadyRecorded
                    "
                    class="grid grid-cols-2 gap-2"
                >
                    <legend class="mb-2 text-sm font-medium">
                        ¿Se realizó la sesión?
                    </legend>
                    <label class="cursor-pointer">
                        <input
                            v-model="note.attendance"
                            class="peer sr-only"
                            type="radio"
                            name="session-attendance"
                            value="attended"
                        />
                        <span
                            class="grid min-h-11 place-items-center rounded-md border px-2 text-sm peer-checked:border-primary peer-checked:bg-accent peer-focus-visible:ring-2"
                            >Realizada</span
                        >
                    </label>
                    <label class="cursor-pointer">
                        <input
                            v-model="note.attendance"
                            class="peer sr-only"
                            type="radio"
                            name="session-attendance"
                            value="not_attended"
                        />
                        <span
                            class="grid min-h-11 place-items-center rounded-md border px-2 text-sm peer-checked:border-primary peer-checked:bg-accent peer-focus-visible:ring-2"
                            >No realizada</span
                        >
                    </label>
                </fieldset>
                <p
                    v-if="sessionOutcome && existingEvolution"
                    class="text-sm text-muted-foreground"
                >
                    La cita ya tiene una nota de evolución. Se conservará al
                    registrar la asistencia.
                </p>
                <p
                    v-else-if="
                        sessionOutcome && note.attendance === 'not_attended'
                    "
                    class="text-sm text-muted-foreground"
                >
                    La cita no generará un cargo. Si estaba cubierta por un
                    paquete, se liberará esa sesión.
                </p>
                <InputError :message="note.errors.attendance" />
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
                <div
                    v-if="
                        !sessionOutcome ||
                        (note.attendance === 'attended' && !existingEvolution)
                    "
                    class="grid gap-2"
                >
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
                >
                    {{
                        sessionOutcome ? 'Guardar cierre' : 'Guardar nota'
                    }}</Button
                >
            </form>
        </PaymentSheetContent>
    </Sheet>
</template>
