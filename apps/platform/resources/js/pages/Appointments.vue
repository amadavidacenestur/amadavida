<script setup lang="ts">
import { createColumnHelper } from '@tanstack/vue-table';
import { Head, Link, router, useForm, setLayoutProps } from '@inertiajs/vue3';
import { computed, h, nextTick, onMounted, ref, watch, watchEffect } from 'vue';
import AppointmentStatusIcon from '@/components/AppointmentStatusIcon.vue';
import DataTable from '@/components/DataTable.vue';
import type { DataTableFeatures } from '@/components/dataTableFeatures';
import InputError from '@/components/InputError.vue';
import ScheduleCalendar from '@/components/ScheduleCalendar.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogClose,
} from '@/components/ui/dialog';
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
    appointments,
    calendar,
    internalAppointments,
    storeAppointment,
    storeInternalAppointment,
    verifyPayment,
} from '@/routes/agenda';
import {
    appointmentStatus,
    isPaymentPending,
    type AppointmentEntry,
} from '@/types/appointments';

type Account = { id: number; name: string };
const props = defineProps<{
    mode: 'applicant' | 'assistant' | 'professional';
    date: string;
    today: string;
    availableDays: Record<string, number>;
    professionalId: number | null;
    clientId: number | null;
    professionals: Account[];
    clients: Account[];
    slots: { start: string; end: string }[];
    appointments: AppointmentEntry[];
    requesting: boolean;
}>();
const customer = props.mode === 'applicant';
const professional = props.mode === 'professional';
const assistant = props.mode === 'assistant';
const title = customer ? 'Mis citas' : 'Citas';
const route = customer ? appointments : internalAppointments;
const requesting = ref(props.requesting);
const requestLink = {
    title: customer ? 'Solicitar cita' : 'Registrar cita',
    href: route({
        query: {
            request: 1,
            ...(!customer && props.professionalId
                ? { professional_id: props.professionalId }
                : {}),
        },
    }),
};

watchEffect(() => {
    const breadcrumbs = professional
        ? [
              { title: 'Agenda', href: calendar() },
              { title, href: route() },
          ]
        : [{ title, href: route() }];

    if (requesting.value) breadcrumbs.push(requestLink);

    setLayoutProps({
        breadcrumbs,
        actionLink: !requesting.value ? requestLink : null,
        headerDescription:
            customer && !requesting.value ? undefined : 'Hora de Quito (UTC−5)',
    });
});

const filters = useForm({
    consult: 1,
    date: props.date,
    professional_id: props.professionalId ? String(props.professionalId) : '',
});
const form = useForm({
    professional_id: props.professionalId ? String(props.professionalId) : '',
    client_id: props.clientId ? String(props.clientId) : '',
    starts_at: '',
    reason: '',
});

const month = ref(props.date.slice(0, 7));

const monthAvailability = computed(() => {
    if (
        props.date.slice(0, 7) !== month.value ||
        props.professionalId !==
            Number(customer ? filters.professional_id : form.professional_id)
    ) {
        return undefined;
    }

    return Object.keys(props.availableDays).sort();
});
const nextAvailableDate = computed(() => {
    const dates = monthAvailability.value;
    if (!dates?.length) return undefined;

    return (
        dates.find((date) => date > filters.date) ??
        dates.find((date) => date !== filters.date)
    );
});
function selectNextAvailableDate() {
    if (nextAvailableDate.value) filters.date = nextAvailableDate.value;
}

const paymentId = ref<number | null>(null);
const pendingPayment = computed(() =>
    props.appointments.find(
        (appointment) =>
            appointment.id === paymentId.value &&
            isPaymentPending(appointment.status),
    ),
);
const paymentOpen = computed({
    get: () => Boolean(pendingPayment.value),
    set: (open: boolean) => {
        if (!open) paymentId.value = null;
    },
});
const dateLabel = new Intl.DateTimeFormat('es-EC', {
    dateStyle: 'full',
    timeZone: 'UTC',
});
function describeDate(date: string) {
    return dateLabel.format(new Date(date + 'T00:00:00Z'));
}

function describeMoment(timestamp: string) {
    const [date, time] = timestamp.split('T');
    return `${describeDate(date)} a las ${time}`;
}

function describeSessionTime(start: string, end: string) {
    return `${start.slice(11)} – ${end.slice(0, 10) === start.slice(0, 10) ? end.slice(11) : describeMoment(end)}`;
}

const appointmentColumnWidths: Record<string, string> = assistant
    ? {
          name: '19%',
          professional_name: '20%',
          starts_at: '27%',
          status: '12%',
          actions: '22%',
      }
    : customer
      ? { name: '28%', starts_at: '35%', status: '13%', actions: '24%' }
      : { name: '38%', starts_at: '45%', status: '17%' };

const column = createColumnHelper<DataTableFeatures, AppointmentEntry>();
const appointmentColumns = column.columns([
    column.accessor('name', {
        header: customer ? 'Profesional' : 'Cliente',
        sortFn: 'text',
        enableHiding: false,
    }),
    ...(assistant
        ? [
              column.accessor('professional_name', {
                  header: 'Profesional',
                  filterFn: 'equalsString',
                  sortFn: 'text',
              }),
          ]
        : []),
    column.accessor('starts_at', {
        header: 'Fecha y hora',
        filterFn: 'includesString',
        sortFn: 'alphanumeric',
        cell: ({ row }) =>
            h('div', { class: 'grid gap-0.5' }, [
                h(
                    'time',
                    { datetime: row.original.starts_at.slice(0, 10) },
                    describeDate(row.original.starts_at.slice(0, 10)),
                ),
                h(
                    'span',
                    { class: 'text-muted-foreground tabular-nums' },
                    describeSessionTime(
                        row.original.starts_at,
                        row.original.ends_at,
                    ),
                ),
            ]),
    }),
    column.accessor((row) => appointmentStatus(row.status), {
        id: 'status',
        header: 'Estado',
        cell: ({ row }) =>
            h(AppointmentStatusIcon, { status: row.original.status }),
        filterFn: 'equalsString',
        sortFn: 'text',
    }),
    ...(assistant || customer
        ? [
              column.display({
                  id: 'actions',
                  header: 'Pago',
                  enableHiding: false,
              }),
          ]
        : []),
]);
const appointmentFilters = computed(() => [
    ...(assistant
        ? [
              {
                  id: 'professional_name',
                  label: 'Profesional',
                  options: [
                      ...new Set(
                          props.professionals.map((account) => account.name),
                      ),
                  ].map((label) => ({ value: label, label })),
              },
          ]
        : []),
    { id: 'starts_at', label: 'Fecha' },
    {
        id: 'status',
        label: 'Estado',
        mobileChips: true,
        options: ['Pendiente de pago', 'Confirmada', 'Apartado vencido'].map(
            (label) => ({ value: label, label }),
        ),
    },
]);

if (customer) {
    watch(
        [() => filters.date, () => filters.professional_id],
        ([date, professionalId], [previousDate, previousProfessional]) => {
            form.reset('starts_at');
            form.clearErrors('starts_at');
            form.professional_id = professionalId;

            filters.get(route.url(), {
                only: ['date', 'professionalId', 'availableDays', 'slots'],
                preserveScroll: true,
                preserveState: true,
                replace: true,
                onSuccess: (page) => {
                    const changedCalendar =
                        professionalId !== previousProfessional ||
                        date.slice(0, 7) !== previousDate.slice(0, 7);
                    const slots = page.props.slots as typeof props.slots;
                    if (
                        !changedCalendar ||
                        slots.length ||
                        filters.date !== date ||
                        filters.professional_id !== professionalId
                    )
                        return;

                    const availableDates = Object.keys(
                        page.props.availableDays as Record<string, number>,
                    ).sort();
                    const firstDate = availableDates.find(
                        (available) => available >= date,
                    );
                    if (firstDate) filters.date = firstDate;
                },
            });
        },
    );
}

onMounted(() => {
    const [onlyProfessional] = props.professionals;
    if (
        requesting.value &&
        !filters.professional_id &&
        props.professionals.length === 1
    ) {
        filters.professional_id = String(onlyProfessional.id);
    }
});

const loadingCalendar = ref(false);

if (!customer) {
    watch(
        [() => filters.date, () => form.professional_id],
        ([date, professionalId], _, onCleanup) => {
            form.reset('starts_at');
            form.clearErrors('starts_at');
            if (!requesting.value || !professionalId) return;
            loadingCalendar.value = true;
            let cancel: (() => void) | undefined;
            onCleanup(() => cancel?.());
            router.get(
                internalAppointments.url(),
                { request: 1, date, professional_id: professionalId },
                {
                    only: ['date', 'professionalId', 'availableDays', 'slots'],
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                    onCancelToken: (token) => {
                        cancel = () => token.cancel();
                    },
                    onFinish: () => {
                        loadingCalendar.value = false;
                    },
                },
            );
        },
    );
}

const verificationId = ref<number | null>(null);
const verification = useForm({ reference: '' });
const verificationOpen = computed({
    get: () => verificationId.value !== null,
    set: (open: boolean) => {
        if (!open) verificationId.value = null;
    },
});

function openVerification(id: number) {
    verification.resetAndClearErrors();
    verificationId.value = id;
}

function confirmPayment() {
    if (verificationId.value === null) return;
    verification.patch(verifyPayment.url(verificationId.value), {
        preserveScroll: true,
        onSuccess: () => {
            verificationId.value = null;
        },
    });
}

function bookSession(start: string) {
    if (
        form.processing ||
        filters.processing ||
        props.date !== filters.date ||
        props.professionalId !== Number(filters.professional_id)
    )
        return;
    form.starts_at = start;
    save();
}

function save() {
    const selectedStart = form.starts_at;
    form.post(
        customer ? storeAppointment.url() : storeInternalAppointment.url(),
        {
            preserveScroll: true,
            onFinish: async () => {
                if (!form.errors.reason) return;
                await nextTick();
                document
                    .getElementById(
                        customer ? 'booking-reason' : 'internal-reason',
                    )
                    ?.focus();
            },
            onSuccess: () => {
                form.reset('client_id', 'starts_at', 'reason');
                requesting.value = false;
                if (customer) {
                    paymentId.value =
                        props.appointments.find(
                            (appointment) =>
                                appointment.status === 'held' &&
                                appointment.starts_at === selectedStart,
                        )?.id ?? null;
                }
            },
        },
    );
}
</script>

<template>
    <section class="mx-auto grid w-full max-w-5xl gap-6 p-4 sm:p-6">
        <Head :title="requesting ? requestLink.title : title" />
        <h1 class="sr-only">{{ requesting ? requestLink.title : title }}</h1>
        <p v-if="customer && requesting" class="text-sm text-muted-foreground">
            Elige un horario con al menos 48 horas de anticipación. La sesión
            queda pendiente de pago durante 12 horas.
        </p>

        <fieldset
            v-if="customer && requesting"
            :disabled="form.processing"
            class="grid min-w-0 gap-5"
        >
            <div class="grid max-w-xs gap-2">
                <Label for="booking-professional">Profesional</Label>
                <Select v-model="filters.professional_id">
                    <SelectTrigger id="booking-professional">
                        <SelectValue placeholder="Selecciona un profesional" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            v-for="account in professionals"
                            :key="account.id"
                            :value="String(account.id)"
                        >
                            {{ account.name }}
                        </SelectItem>
                    </SelectContent>
                </Select>
                <InputError :message="filters.errors.professional_id" />
            </div>

            <div
                v-if="filters.professional_id"
                class="grid gap-6 border-t pt-5 lg:grid-cols-2"
            >
                <div class="grid content-start gap-3">
                    <ScheduleCalendar
                        v-model="filters.date"
                        v-model:month="month"
                        :today="today"
                        :markers="monthAvailability ? availableDays : undefined"
                    />
                    <p
                        v-if="monthAvailability"
                        class="text-sm text-muted-foreground"
                        aria-live="polite"
                    >
                        {{
                            monthAvailability.length === 0
                                ? 'Sin horarios disponibles este mes. Consulta el mes siguiente.'
                                : monthAvailability.length === 1
                                  ? '1 día con horarios disponibles este mes'
                                  : `${monthAvailability.length} días con horarios disponibles este mes`
                        }}
                    </p>
                </div>
                <section
                    class="grid content-start gap-3 border-t pt-4 lg:border-t-0 lg:border-l lg:pt-0 lg:pl-5"
                >
                    <h2 class="font-semibold">
                        Horarios del
                        {{ describeDate(filters.date) }}
                    </h2>
                    <p
                        v-if="filters.processing"
                        role="status"
                        class="text-sm text-muted-foreground"
                    >
                        Consultando horarios…
                    </p>
                    <p
                        v-else-if="!slots.length"
                        class="text-sm text-muted-foreground"
                    >
                        No hay horarios disponibles para este día. Elige otra
                        fecha en el calendario.
                    </p>
                    <div v-else class="grid gap-3">
                        <div class="grid gap-2">
                            <Label for="booking-reason"
                                >Motivo de la sesión (obligatorio)</Label
                            >
                            <textarea
                                id="booking-reason"
                                required
                                v-model="form.reason"
                                rows="3"
                                maxlength="1000"
                                :aria-invalid="Boolean(form.errors.reason)"
                                aria-describedby="booking-reason-hint booking-reason-error"
                                class="rounded-md border border-input bg-background px-3 py-2 text-base focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            />
                            <p
                                id="booking-reason-hint"
                                class="text-sm text-muted-foreground"
                            >
                                Describe brevemente el motivo. Después, elige un
                                horario para apartar la sesión.
                            </p>
                            <InputError
                                id="booking-reason-error"
                                :message="form.errors.reason"
                            />
                        </div>
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                            <Button
                                v-for="slot in slots"
                                :key="slot.start"
                                type="button"
                                variant="outline"
                                class="grid h-auto min-h-11 gap-0.5 px-2 py-2 tabular-nums"
                                :aria-label="`Apartar sesión de ${slot.start.slice(11)} a ${slot.end.slice(11)}`"
                                @click="bookSession(slot.start)"
                            >
                                <span
                                    >{{ slot.start.slice(11) }} –
                                    {{ slot.end.slice(11) }}</span
                                >
                                <span class="text-xs text-muted-foreground"
                                    >Apartar sesión</span
                                >
                            </Button>
                        </div>
                    </div>
                    <Button
                        v-if="nextAvailableDate && !filters.processing"
                        type="button"
                        variant="outline"
                        class="justify-self-start"
                        @click="selectNextAvailableDate"
                    >
                        Consultar {{ describeDate(nextAvailableDate) }}
                    </Button>
                    <InputError :message="form.errors.starts_at" />
                    <p
                        v-if="form.processing"
                        role="status"
                        class="text-sm text-muted-foreground"
                    >
                        Apartando sesión…
                    </p>
                </section>
            </div>
        </fieldset>

        <form
            novalidate
            v-if="!customer && requesting"
            class="grid gap-4"
            @submit.prevent="save"
        >
            <div v-if="!professional" class="grid gap-2">
                <Label for="appointment-professional"
                    >Profesional de la cita</Label
                >
                <Select v-model="form.professional_id" required>
                    <SelectTrigger id="appointment-professional" class="w-56"
                        ><SelectValue placeholder="Selecciona un profesional"
                    /></SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            v-for="account in professionals"
                            :key="account.id"
                            :value="String(account.id)"
                            >{{ account.name }}</SelectItem
                        >
                    </SelectContent>
                </Select>
                <InputError :message="form.errors.professional_id" />
            </div>
            <div class="grid gap-2">
                <Label for="appointment-client">Cliente</Label>
                <Select v-model="form.client_id" required>
                    <SelectTrigger id="appointment-client" class="w-56"
                        ><SelectValue placeholder="Selecciona un cliente"
                    /></SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            v-for="account in clients"
                            :key="account.id"
                            :value="String(account.id)"
                            >{{ account.name }}</SelectItem
                        >
                    </SelectContent>
                </Select>
                <InputError :message="form.errors.client_id" />
            </div>
            <div class="grid gap-5 border-y py-4 lg:grid-cols-2">
                <ScheduleCalendar
                    v-model="filters.date"
                    v-model:month="month"
                    :today="today"
                    :markers="monthAvailability ? availableDays : undefined"
                    marker-label="Con horarios sugeridos"
                />
                <section class="grid content-start gap-3">
                    <h2 class="font-semibold">
                        {{ describeDate(filters.date) }}
                    </h2>
                    <p
                        v-if="loadingCalendar"
                        role="status"
                        class="text-sm text-muted-foreground"
                    >
                        Consultando horarios sugeridos…
                    </p>
                    <fieldset
                        v-else-if="
                            slots.length &&
                            date === filters.date &&
                            professionalId === Number(form.professional_id)
                        "
                        class="flex flex-wrap gap-2"
                    >
                        <legend class="sr-only">Horario de la cita</legend>
                        <label
                            v-for="slot in slots"
                            :key="slot.start"
                            class="cursor-pointer"
                        >
                            <input
                                v-model="form.starts_at"
                                :value="slot.start"
                                type="radio"
                                name="internal-slot"
                                class="peer sr-only"
                            />
                            <span
                                class="grid min-h-11 place-items-center rounded-md border px-3 text-sm peer-checked:border-primary peer-checked:bg-accent peer-focus-visible:ring-2"
                            >
                                {{ slot.start.slice(11) }} –
                                {{ slot.end.slice(11) }}
                            </span>
                        </label>
                    </fieldset>
                    <p v-else class="text-sm text-muted-foreground">
                        {{
                            form.professional_id
                                ? 'No hay horarios disponibles para esta fecha.'
                                : 'Selecciona un profesional para ver sus horarios.'
                        }}
                    </p>
                    <InputError :message="form.errors.starts_at" />
                </section>
            </div>
            <div class="grid max-w-xl gap-2">
                <Label for="internal-reason"
                    >Motivo de la sesión (obligatorio)</Label
                >
                <textarea
                    id="internal-reason"
                    required
                    v-model="form.reason"
                    rows="3"
                    maxlength="1000"
                    :aria-invalid="Boolean(form.errors.reason)"
                    aria-describedby="internal-reason-error"
                    class="rounded-md border border-input bg-background px-3 py-2 text-base focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                />
                <InputError
                    id="internal-reason-error"
                    :message="form.errors.reason"
                />
            </div>
            <div class="flex flex-wrap gap-2">
                <Button type="submit" :disabled="form.processing"
                    >Registrar cita</Button
                >
                <Button v-if="professional" as-child variant="outline"
                    ><Link :href="calendar()">Volver a la agenda</Link></Button
                >
            </div>
        </form>

        <section
            v-if="!requesting && (customer || assistant || professionalId)"
            class="grid gap-3"
        >
            <h2 v-if="professional" class="font-semibold">
                Citas de la fecha consultada
            </h2>
            <DataTable
                :data="props.appointments"
                :columns="appointmentColumns"
                :column-widths="appointmentColumnWidths"
                :column-alignments="{ status: 'center', actions: 'right' }"
                :filters="appointmentFilters"
                search-label="Buscar citas"
                empty-message="Todavía no hay citas para mostrar."
            >
                <template #actions="{ row: appointment }">
                    <div
                        v-if="isPaymentPending(appointment.status)"
                        class="grid justify-items-end gap-1"
                    >
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            class="h-auto min-h-8 max-w-full whitespace-normal"
                            @click="
                                assistant
                                    ? openVerification(appointment.id)
                                    : (paymentId = appointment.id)
                            "
                        >
                            {{
                                assistant ? 'Verificar pago' : 'Registrar pago'
                            }}
                        </Button>
                        <span
                            v-if="appointment.held_until"
                            class="text-xs text-muted-foreground"
                        >
                            Vence el
                            {{ describeMoment(appointment.held_until) }}
                        </span>
                    </div>
                    <span v-else aria-label="Sin acción de pago">—</span>
                </template>
                <template #mobile="{ rows }">
                    <ul>
                        <li
                            v-for="appointment in rows"
                            :key="appointment.id"
                            class="grid gap-4 text-sm"
                        >
                            <div class="grid gap-2">
                                <p class="font-semibold wrap-anywhere">
                                    {{ appointment.name }}
                                </p>
                                <AppointmentStatusIcon
                                    :status="appointment.status"
                                    show-label
                                />
                            </div>
                            <dl class="grid gap-3 border-t pt-3">
                                <div
                                    v-if="
                                        assistant &&
                                        appointment.professional_name
                                    "
                                    class="grid gap-1"
                                >
                                    <dt
                                        class="text-xs font-medium text-muted-foreground"
                                    >
                                        Profesional
                                    </dt>
                                    <dd class="wrap-anywhere">
                                        {{ appointment.professional_name }}
                                    </dd>
                                </div>
                                <div class="grid gap-1">
                                    <dt
                                        class="text-xs font-medium text-muted-foreground"
                                    >
                                        Fecha y hora
                                    </dt>
                                    <dd class="grid gap-0.5">
                                        <time
                                            :datetime="
                                                appointment.starts_at.slice(
                                                    0,
                                                    10,
                                                )
                                            "
                                            >{{
                                                describeDate(
                                                    appointment.starts_at.slice(
                                                        0,
                                                        10,
                                                    ),
                                                )
                                            }}</time
                                        >
                                        <span
                                            class="text-muted-foreground tabular-nums"
                                            >{{
                                                describeSessionTime(
                                                    appointment.starts_at,
                                                    appointment.ends_at,
                                                )
                                            }}</span
                                        >
                                    </dd>
                                </div>
                                <div
                                    v-if="
                                        appointment.status === 'held' &&
                                        appointment.held_until
                                    "
                                    class="grid gap-1"
                                >
                                    <dt
                                        class="text-xs font-medium text-muted-foreground"
                                    >
                                        Vence el
                                    </dt>
                                    <dd>
                                        {{
                                            describeMoment(
                                                appointment.held_until,
                                            )
                                        }}
                                    </dd>
                                </div>
                            </dl>
                            <div
                                v-if="
                                    (customer || assistant) &&
                                    isPaymentPending(appointment.status)
                                "
                                class="flex justify-end border-t pt-3"
                            >
                                <Button
                                    type="button"
                                    variant="outline"
                                    class="min-h-11"
                                    @click="
                                        assistant
                                            ? openVerification(appointment.id)
                                            : (paymentId = appointment.id)
                                    "
                                >
                                    {{
                                        assistant
                                            ? 'Verificar pago'
                                            : 'Registrar pago'
                                    }}
                                </Button>
                            </div>
                        </li>
                    </ul>
                </template>
            </DataTable>
        </section>
        <Dialog v-if="assistant" v-model:open="verificationOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Verificar pago</DialogTitle>
                    <DialogDescription
                        >Confirma únicamente un pago que ya verificaste. Al
                        guardar, la cita quedará confirmada.</DialogDescription
                    >
                </DialogHeader>
                <form
                    novalidate
                    class="grid gap-3"
                    @submit.prevent="confirmPayment"
                >
                    <Label for="verified-payment-reference"
                        >Referencia del pago (obligatoria)</Label
                    >
                    <Input
                        id="verified-payment-reference"
                        v-model="verification.reference"
                        maxlength="120"
                        required
                    />
                    <InputError :message="verification.errors.reference" />
                    <Button type="submit" :disabled="verification.processing"
                        >Confirmar pago</Button
                    >
                </form>
            </DialogContent>
        </Dialog>

        <Dialog v-if="customer" v-model:open="paymentOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Registrar pago</DialogTitle>
                    <DialogDescription>
                        {{ pendingPayment?.name }} ·
                        {{
                            pendingPayment
                                ? describeMoment(pendingPayment.starts_at)
                                : ''
                        }}
                    </DialogDescription>
                </DialogHeader>
                <p class="text-sm">
                    Tu cita está pendiente de pago.
                    <template v-if="pendingPayment?.held_until"
                        >El apartado vence el
                        {{
                            describeMoment(pendingPayment.held_until)
                        }}.</template
                    >
                </p>
                <p class="text-sm text-muted-foreground">
                    Aquí podrás registrar el comprobante del pago. Esta función
                    es una vista previa y todavía no recibe pagos ni
                    comprobantes.
                </p>
                <DialogClose as-child
                    ><Button type="button" variant="outline"
                        >Entendido</Button
                    ></DialogClose
                >
            </DialogContent>
        </Dialog>
    </section>
</template>
