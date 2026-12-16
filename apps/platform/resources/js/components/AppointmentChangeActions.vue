<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import ScheduleCalendar from '@/components/ScheduleCalendar.vue';
import PaymentSheetContent from '@/components/PaymentSheetContent.vue';
import { Sheet } from '@/components/ui/sheet';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Label } from '@/components/ui/label';
import { useManagementConfirmation } from '@/composables/useManagementConfirmation';
import { describeCompactMoment, todayInQuito } from '@/lib/localDate';
import { changeAppointment, changeSlots } from '@/routes/agenda';

const props = defineProps<{
    appointmentId: number;
    currentStart: string;
    paymentStatus?: 'verified' | 'waived' | 'unverified';
    operation: 'cancel' | 'reschedule';
    paymentPending: boolean;
    outstandingBalance?: boolean;
    allowSameDay?: boolean;
}>();
const open = defineModel<boolean>('open', { required: true });
const today = todayInQuito();
const firstDate = new Date(today + 'T00:00:00Z');
if (!props.allowSameDay) firstDate.setUTCDate(firstDate.getUTCDate() + 2);
const date = ref(firstDate.toISOString().slice(0, 10));
const month = ref(date.value.slice(0, 7));
const slots = ref<string[]>([]);
const availableDays = ref<Record<string, number>>({});
const availabilityError = ref(false);

watch(
    month,
    async (selected, _, onCleanup) => {
        if (props.operation !== 'reschedule') return;
        availableDays.value = {};
        availabilityError.value = false;
        const request = new AbortController();
        onCleanup(() => request.abort());

        try {
            const response = await fetch(
                changeSlots.url(props.appointmentId, {
                    query: { month: selected },
                }),
                {
                    signal: request.signal,
                    headers: { Accept: 'application/json' },
                },
            );
            if (!response.ok)
                throw new Error('Could not load monthly availability');
            const days = await response.json();
            if (!request.signal.aborted) availableDays.value = days;
        } catch {
            if (!request.signal.aborted) availabilityError.value = true;
        }
    },
    { immediate: true },
);
const loading = ref(false);
const loadError = ref(false);
const form = useForm({
    action: props.operation,
    expected_start: props.currentStart,
    starts_at: '',
    reason: '',
});
const { action, validating, error, review, confirm, cancel } =
    useManagementConfirmation();

watch(
    [date, () => props.currentStart, () => props.operation],
    async ([selected, currentStart, operation], _, onCleanup) => {
        form.expected_start = currentStart;
        form.action = operation;
        form.starts_at = '';
        slots.value = [];
        loadError.value = false;
        loading.value = Boolean(selected && operation === 'reschedule');
        if (!loading.value) return;
        const request = new AbortController();
        onCleanup(() => request.abort());

        try {
            const response = await fetch(
                changeSlots.url(props.appointmentId, {
                    query: { date: selected },
                }),
                {
                    signal: request.signal,
                    headers: { Accept: 'application/json' },
                },
            );
            if (!response.ok)
                throw new Error('Could not load appointment times');
            slots.value = await response.json();
        } catch {
            if (!request.signal.aborted) loadError.value = true;
        } finally {
            if (!request.signal.aborted) loading.value = false;
        }
    },
    { immediate: true },
);

function applyChange() {
    form.patch(changeAppointment.url(props.appointmentId), {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
            form.reset('reason');
        },
    });
}

function reviewChange() {
    if (form.action === 'cancel') {
        applyChange();
        return;
    }

    void review(
        {
            title: 'Confirmar reprogramación',
            description: `La cita se moverá al ${describeCompactMoment(form.starts_at)}. ${props.paymentPending ? 'Se conserva el plazo original de pago.' : props.outstandingBalance ? 'El saldo pendiente se mantiene.' : 'Se mantienen los datos de pago.'}`,
            apply: applyChange,
        },
        {
            url: changeAppointment.url(props.appointmentId),
            method: 'patch',
            data: () => form.data(),
            setErrors: (errors) => form.clearErrors().setError(errors),
        },
    );
}
</script>

<template>
    <Sheet v-model:open="open">
        <PaymentSheetContent
            :title="
                operation === 'reschedule'
                    ? 'Reprogramar cita'
                    : 'Cancelar cita'
            "
            :description="`Horario actual · ${describeCompactMoment(currentStart)} · Hora de Quito`"
        >
            <Alert v-if="operation === 'cancel'">
                <AlertTitle
                    >Estado del pago ·
                    {{
                        paymentStatus === 'verified'
                            ? 'Pago verificado'
                            : paymentStatus === 'waived'
                              ? 'Sin costo'
                              : 'Sin verificación de pago registrada'
                    }}</AlertTitle
                >
                <AlertDescription>
                    El horario quedará libre y se avisará a las personas
                    involucradas.
                    <template v-if="paymentStatus === 'verified'">
                        El pago quedará registrado y Amada Vida revisará si
                        corresponde una devolución o un saldo a favor.
                    </template>
                </AlertDescription>
            </Alert>
            <div v-if="action" class="grid gap-4">
                <h3 class="font-semibold">{{ action.title }}</h3>
                <p class="text-sm">{{ action.description }}</p>
                <div class="grid gap-2 sm:flex sm:justify-end">
                    <Button type="button" variant="outline" @click="cancel"
                        >Volver</Button
                    >
                    <Button type="button" @click="confirm"
                        >Confirmar cambio</Button
                    >
                </div>
            </div>
            <form
                v-else
                novalidate
                class="grid gap-3"
                @submit.prevent="reviewChange"
            >
                <template v-if="operation === 'reschedule'">
                    <ScheduleCalendar
                        v-model="date"
                        v-model:month="month"
                        :today="today"
                        :min-date="today"
                        :markers="availableDays"
                        marker-label="horarios disponibles"
                        show-capacity
                    />
                    <p
                        v-if="availabilityError"
                        role="alert"
                        class="text-sm text-destructive"
                    >
                        No fue posible cargar los indicadores del mes. Puedes
                        consultar un día directamente.
                    </p>
                    <p v-if="loading" class="text-sm text-muted-foreground">
                        Consultando horarios…
                    </p>
                    <p
                        v-else-if="loadError"
                        role="alert"
                        class="text-sm text-destructive"
                    >
                        No fue posible consultar los horarios. Vuelve a
                        seleccionar la fecha.
                    </p>
                    <p
                        v-else-if="date && !slots.length"
                        class="text-sm text-muted-foreground"
                    >
                        No hay horarios disponibles para esa fecha.
                    </p>
                    <fieldset v-else-if="slots.length" class="grid gap-2">
                        <legend class="mb-2 text-sm font-medium">
                            Horarios disponibles · Hora de Quito
                        </legend>
                        <div class="flex flex-wrap gap-2">
                            <label
                                v-for="slot in slots"
                                :key="slot"
                                class="flex min-h-11 cursor-pointer items-center gap-2 rounded-md border px-3 has-checked:border-primary has-checked:bg-accent"
                            >
                                <input
                                    v-model="form.starts_at"
                                    type="radio"
                                    name="appointment-change-slot"
                                    :value="slot"
                                    class="accent-primary"
                                />
                                <span class="font-mono text-sm">{{
                                    slot.slice(11)
                                }}</span>
                            </label>
                        </div>
                    </fieldset>
                    <InputError :message="form.errors.starts_at" />
                </template>
                <div class="grid gap-2">
                    <Label for="appointment-change-reason">{{
                        operation === 'reschedule'
                            ? 'Motivo de la reprogramación'
                            : 'Motivo de la cancelación'
                    }}</Label>
                    <textarea
                        id="appointment-change-reason"
                        v-model="form.reason"
                        rows="3"
                        required
                        maxlength="500"
                        class="w-full rounded-md border border-input bg-background p-3 text-sm"
                    />
                    <p
                        v-if="operation === 'reschedule'"
                        class="text-xs text-muted-foreground"
                    >
                        El motivo será visible para quienes pueden consultar
                        esta cita.
                    </p>
                    <InputError :message="form.errors.reason" />
                </div>
                <InputError
                    :message="
                        form.errors.action ||
                        form.errors.expected_start ||
                        error
                    "
                />
                <Button
                    type="submit"
                    :variant="
                        operation === 'cancel' ? 'destructive' : 'default'
                    "
                    class="min-h-11 w-full sm:w-fit"
                    :disabled="
                        validating ||
                        form.processing ||
                        !form.reason.trim() ||
                        (form.action === 'reschedule' && !form.starts_at)
                    "
                >
                    {{
                        form.action === 'reschedule'
                            ? 'Revisar nuevo horario'
                            : 'Confirmar cancelación'
                    }}
                </Button>
            </form>
        </PaymentSheetContent>
    </Sheet>
</template>
