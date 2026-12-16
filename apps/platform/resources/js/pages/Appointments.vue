<script setup lang="ts">
import { Info } from '@lucide/vue';
import { createColumnHelper } from '@tanstack/vue-table';
import { useMobileViewport } from '@/composables/useMobileViewport';
import {
    Head,
    Link,
    router,
    useForm,
    setLayoutProps,
    usePage,
} from '@inertiajs/vue3';
import { computed, h, nextTick, ref, watch, watchEffect } from 'vue';
import ManagementConfirmation from '@/components/ManagementConfirmation.vue';
import { useManagementConfirmation } from '@/composables/useManagementConfirmation';
import AppointmentChangeActions from '@/components/AppointmentChangeActions.vue';
import AppointmentReceiptSheet from '@/components/AppointmentReceiptSheet.vue';
import AppointmentRowActions from '@/components/AppointmentRowActions.vue';
import AppointmentPaymentSheet from '@/components/AppointmentPaymentSheet.vue';
import AppointmentTransferFields from '@/components/AppointmentTransferFields.vue';
import AppointmentStatusIcon from '@/components/AppointmentStatusIcon.vue';
import DataTable from '@/components/DataTable.vue';
import MobileTableRow from '@/components/MobileTableRow.vue';
import type { DataTableFeatures } from '@/components/dataTableFeatures';
import InputError from '@/components/InputError.vue';
import PaymentSheetContent from '@/components/PaymentSheetContent.vue';
import SessionCoverage from '@/components/SessionCoverage.vue';
import ScheduleCalendar from '@/components/ScheduleCalendar.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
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
    showAppointment,
    showInternalAppointment,
    payments,
} from '@/routes/agenda';
import {
    index as patients,
    show as showPatient,
} from '@/routes/clinicalRecords';
import { showClient, showProfessional } from '@/routes/staff';
import { index as intakeRequests, show as showIntake } from '@/routes/intake';
import {
    describeDate,
    describeMoment,
    describeShortMoment,
} from '@/lib/localDate';
import {
    appointmentStatus,
    appointmentStatusLabel,
    professionalAppointmentStatus,
    describeSessionTime,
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
    listFilters: { date: string | null; professionalId: number | null };
    assignedProfessional: string | null;
    clientId: number | null;
    professionals: Account[];
    clients: Account[];
    carePackages: {
        id: number;
        patientId: number;
        remaining: number;
        discountConfirmed: boolean | null;
    }[];
    initialInterviewPrice: string | null;
    intake: { id: number; name: string; price: string | null } | null;
    slots: { start: string; end: string }[];
    appointments: AppointmentEntry[];
    requesting: boolean;
}>();
const customer = props.mode === 'applicant';
const professional = props.mode === 'professional';
const assistant = props.mode === 'assistant';
const title = customer ? 'Mis citas' : 'Citas';
const route = customer ? appointments : internalAppointments;
const page = usePage();

function appointmentDetail(id: number) {
    if (customer) {
        return showAppointment.url(id);
    }

    return showInternalAppointment.url(id, {
        query:
            page.url.split('?')[0] === payments.url()
                ? { from: 'payments' }
                : {},
    });
}

const requesting = ref(props.requesting);
const bookingSource = computed(() => {
    const query = new URLSearchParams(page.url.split('?')[1]);
    const from = query.get('from');
    const appointmentId = Number(query.get('previous_appointment_id'));

    if (professional && from === 'patients')
        return { query: { from }, title: 'Pacientes', href: patients() };
    if (professional && from === 'patient' && props.clientId) {
        return {
            query: { from },
            title: 'Ficha clínica',
            href: showPatient(props.clientId),
        };
    }
    if (
        professional &&
        from === 'appointment' &&
        Number.isSafeInteger(appointmentId) &&
        appointmentId > 0
    ) {
        return {
            query: { from, previous_appointment_id: appointmentId },
            title: 'Detalle de cita',
            href: showInternalAppointment(appointmentId),
        };
    }
    if (assistant && from === 'client' && props.clientId) {
        return {
            query: { from },
            title: 'Detalle del paciente',
            href: showClient(props.clientId),
        };
    }
    if (assistant && from === 'professional' && props.professionalId) {
        return {
            query: { from },
            title: 'Detalle del profesional',
            href: showProfessional(props.professionalId),
        };
    }
    return null;
});
const requestLink = {
    title: props.intake
        ? 'Agendar entrevista'
        : customer
          ? 'Solicitar cita'
          : 'Registrar cita',
    href: route({
        query: {
            request: 1,
            ...(props.intake ? { intake_request_id: props.intake.id } : {}),
            ...(!customer && props.professionalId
                ? { professional_id: props.professionalId }
                : {}),
        },
    }),
};

watchEffect(() => {
    const breadcrumbs = props.intake
        ? [
              { title: 'Solicitudes', href: intakeRequests() },
              {
                  title: 'Detalle de solicitud',
                  href: showIntake(props.intake.id),
              },
          ]
        : professional
          ? [
                { title: 'Agenda', href: calendar() },
                { title, href: route() },
            ]
          : [{ title, href: route() }];

    if (requesting.value && bookingSource.value) {
        breadcrumbs.splice(0, breadcrumbs.length, bookingSource.value);
    }
    if (requesting.value) breadcrumbs.push(requestLink);

    setLayoutProps({
        breadcrumbs,
        actionLink:
            !requesting.value && (!customer || props.assignedProfessional)
                ? requestLink
                : null,
        headerDescription:
            customer && !requesting.value ? undefined : 'Hora de Quito (UTC−5)',
    });
});

const filters = useForm({
    consult: 1,
    date: props.date,
});
const confirmPaymentOpen = ref(false);
const selectedPayment = ref<AppointmentEntry | null>(null);
const listPaymentOpen = ref(false);

function openListPayment(appointment: AppointmentEntry) {
    selectedPayment.value = appointment;
    listPaymentOpen.value = true;
}
const selectedChange = ref<{
    appointment: AppointmentEntry;
    operation: 'cancel' | 'reschedule';
} | null>(null);
const listChangeOpen = ref(false);
const selectedReceipt = ref<AppointmentEntry | null>(null);
const listReceiptOpen = ref(false);
function openListChange(
    appointment: AppointmentEntry,
    operation: 'cancel' | 'reschedule',
) {
    selectedChange.value = { appointment, operation };
    listChangeOpen.value = true;
}
function openListReceipt(appointment: AppointmentEntry) {
    selectedReceipt.value = appointment;
    listReceiptOpen.value = true;
}
const bookingConfirmationOpen = ref(false);
const isMobile = useMobileViewport();
const form = useForm({
    professional_id: props.professionalId ? String(props.professionalId) : '',
    client_id: props.clientId ? String(props.clientId) : '',
    care_package_id: '',
    intake_request_id: props.intake?.id ?? null,
    first_contact: false,
    contact: { name: '', email: '', whatsapp: '', accepts_data_use: false },
    starts_at: '',
    reason: '',
    bank: '',
    paid_on: '',
    voucher: '',
    receipt: null as File | null,
});

const interviewBooking = computed(
    () => Boolean(props.intake) || form.first_contact,
);
const interviewPrice = computed(() =>
    props.intake ? props.intake.price : props.initialInterviewPrice,
);
const contactFields = [
    {
        key: 'name',
        label: 'Nombre y apellido',
        type: 'text',
        autocomplete: 'name',
    },
    {
        key: 'email',
        label: 'Correo electrónico',
        type: 'email',
        autocomplete: 'email',
    },
    { key: 'whatsapp', label: 'WhatsApp', type: 'tel', autocomplete: 'tel' },
] as const;

const month = ref(props.date.slice(0, 7));

const monthAvailability = computed(() => {
    if (
        props.date.slice(0, 7) !== month.value ||
        props.professionalId !==
            Number(customer ? props.professionalId : form.professional_id)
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
      : {
            name: '26%',
            starts_at: '28%',
            type: '17%',
            status: '14%',
            actions: '15%',
        };

const column = createColumnHelper<DataTableFeatures, AppointmentEntry>();
const appointmentColumns = column.columns([
    column.accessor('name', {
        header: customer ? 'Profesional' : 'Persona atendida',
        sortFn: 'text',
        enableHiding: false,
        cell: ({ row }) =>
            h('div', { class: 'grid gap-1' }, [
                h('span', row.original.name),
                !professional && row.original.is_initial_interview
                    ? h(
                          Badge,
                          { variant: 'secondary' },
                          () => 'Primer contacto',
                      )
                    : null,
            ]),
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
                !professional &&
                row.original.held_until &&
                isPaymentPending(row.original.status)
                    ? h(
                          'time',
                          {
                              datetime: row.original.held_until,
                              class: 'text-xs text-muted-foreground',
                          },
                          `Vence el ${describeMoment(row.original.held_until)}`,
                      )
                    : null,
            ]),
    }),
    ...(professional
        ? [
              column.accessor(
                  (row) =>
                      row.is_initial_interview
                          ? 'Entrevista inicial'
                          : 'Sesión regular',
                  {
                      id: 'type',
                      header: 'Tipo de cita',
                      filterFn: 'equalsString',
                      sortFn: 'text',
                  },
              ),
          ]
        : []),
    column.accessor(
        (row) =>
            row.attendance
                ? row.attendance === 'attended'
                    ? 'Realizada'
                    : 'No realizada'
                : professional
                  ? professionalAppointmentStatus(row.status)
                  : appointmentStatus(row.status),
        {
            id: 'status',
            header: 'Estado',
            cell: ({ row }) =>
                row.original.attendance
                    ? row.original.attendance === 'attended'
                        ? 'Realizada'
                        : 'No realizada'
                    : h(AppointmentStatusIcon, {
                          status: row.original.status,
                          hasTransfer: row.original.has_transfer,
                          inline: true,
                          operational: professional,
                      }),
            filterFn: 'equalsString',
            sortFn: 'text',
        },
    ),
    column.display({ id: 'actions', header: 'Acciones', enableHiding: false }),
]);
const remoteAppointmentFilters = computed(() =>
    customer
        ? undefined
        : {
              starts_at: props.listFilters.date ?? undefined,
              ...(assistant
                  ? {
                        professional_name:
                            props.listFilters.professionalId?.toString(),
                    }
                  : {}),
          },
);

function updateAppointmentFilters(values: Record<string, string | undefined>) {
    if (customer) return;

    const query = new URLSearchParams(page.url.split('?')[1]);
    query.delete('date');
    if (values.starts_at) query.set('date', values.starts_at);
    query.delete('professional_id');
    if (assistant && values.professional_name)
        query.set('professional_id', values.professional_name);

    router.get(internalAppointments.url(), Object.fromEntries(query), {
        preserveState: true,
        preserveScroll: true,
    });
}

const appointmentFilters = computed(() => [
    ...(assistant
        ? [
              {
                  id: 'professional_name',
                  label: 'Profesional',
                  options: props.professionals.map((account) => ({
                      value: String(account.id),
                      label: account.name,
                  })),
              },
          ]
        : []),
    { id: 'starts_at', label: 'Fecha' },
    professional
        ? {
              id: 'type',
              label: 'Tipo de cita',
              mobileChips: true,
              options: ['Sesión regular', 'Entrevista inicial'].map(
                  (label) => ({ value: label, label }),
              ),
          }
        : {
              id: 'status',
              label: 'Estado',
              mobileChips: true,
              options: [
                  'Pendiente de pago',
                  'Confirmada',
                  'Realizada',
                  'No realizada',
                  'Cancelada',
                  'Apartado vencido',
              ].map((label) => ({ value: label, label })),
          },
]);

if (customer) {
    watch(
        () => filters.date,
        (date, previousDate) => {
            form.reset('starts_at');
            form.clearErrors('starts_at');

            filters.get(route.url(), {
                only: ['date', 'professionalId', 'availableDays', 'slots'],
                preserveScroll: true,
                preserveState: true,
                replace: true,
                onSuccess: (page) => {
                    const changedCalendar =
                        date.slice(0, 7) !== previousDate.slice(0, 7);
                    const slots = page.props.slots as typeof props.slots;
                    if (
                        !changedCalendar ||
                        slots.length ||
                        filters.date !== date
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

const patientPackage = computed(() =>
    props.carePackages.find(
        (item) =>
            String(item.patientId) ===
            (customer ? String(page.props.auth.user.id) : form.client_id),
    ),
);
watch(
    () => form.client_id,
    () => form.reset('care_package_id'),
);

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
                {
                    request: 1,
                    ...bookingSource.value?.query,
                    date,
                    professional_id: professionalId,
                    ...(form.client_id ? { client_id: form.client_id } : {}),
                    ...(props.intake
                        ? { intake_request_id: props.intake.id }
                        : {}),
                },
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

const selectedSlot = computed(() =>
    props.slots.find((slot) => slot.start === form.starts_at),
);
const selectedProfessional = computed(() =>
    props.professionals.find(
        (professional) => professional.id === props.professionalId,
    ),
);

const canReviewSession = computed(
    () =>
        Boolean(selectedSlot.value) &&
        !form.processing &&
        !filters.processing &&
        props.date === filters.date &&
        props.professionalId !== null,
);

const {
    action,
    validating,
    error: confirmationError,
    review,
    confirm,
    cancel,
} = useManagementConfirmation();

function reviewInternalAppointment() {
    if (!professional) {
        save();
        return;
    }

    void review(
        {
            title: 'Confirmar registro de cita',
            description: interviewBooking.value
                ? 'Se registrará el primer contacto con la entrevista en el horario seleccionado.'
                : form.care_package_id
                  ? 'Se reservará una sesión del paquete para esta cita.'
                  : 'La cita se registrará en el horario seleccionado. El cargo se genera al marcar la sesión como realizada.',
            apply: () => save(),
        },
        {
            url: storeInternalAppointment.url(),
            method: 'post',
            data: () => form.data(),
            setErrors: (errors) => form.clearErrors().setError(errors),
        },
    );
}

function save(confirmPayment = false) {
    const selectedStart = form.starts_at;
    form.transform(({ bank, paid_on, voucher, receipt, ...appointment }) =>
        confirmPayment
            ? {
                  ...appointment,
                  bank,
                  paid_on,
                  voucher,
                  receipt,
                  confirm_payment: true,
              }
            : appointment,
    ).post(customer ? storeAppointment.url() : storeInternalAppointment.url(), {
        preserveScroll: true,
        onError: (errors) => {
            bookingConfirmationOpen.value = false;
            if (
                Object.keys(errors).some(
                    (field) =>
                        !['bank', 'paid_on', 'voucher', 'receipt'].includes(
                            field,
                        ),
                )
            ) {
                confirmPaymentOpen.value = false;
            }
        },
        onFinish: async () => {
            if (!form.errors.reason) return;
            await nextTick();
            document
                .getElementById(customer ? 'booking-reason' : 'internal-reason')
                ?.focus();
        },
        onSuccess: () => {
            bookingConfirmationOpen.value = false;
            form.reset(
                'client_id',
                'care_package_id',
                'first_contact',
                'contact',
                'starts_at',
                'reason',
                'bank',
                'paid_on',
                'voucher',
                'receipt',
            );
            confirmPaymentOpen.value = false;
            requesting.value = false;
            if (customer) {
                const appointment = props.appointments.find(
                    (entry) =>
                        entry.status === 'held' &&
                        entry.starts_at === selectedStart,
                );
                if (appointment)
                    router.visit(appointmentDetail(appointment.id));
            }
        },
    });
}
</script>

<template>
    <section
        class="grid w-full min-w-0 gap-6 p-4 sm:p-6"
        :class="{ 'mx-auto max-w-5xl': requesting }"
    >
        <Head :title="requesting ? requestLink.title : title" />
        <h1 class="sr-only">{{ requesting ? requestLink.title : title }}</h1>
        <p
            v-if="customer && requesting && assignedProfessional"
            class="text-sm text-muted-foreground"
        >
            Elige un horario con al menos 48 horas de anticipación.
            {{
                patientPackage
                    ? 'Puedes usar una sesión del paquete o pagar la cita de forma individual.'
                    : 'Para confirmar la cita, tendrás 12 horas para pagar.'
            }}
        </p>

        <fieldset
            v-if="customer && requesting"
            :disabled="form.processing"
            class="grid min-w-0 gap-5"
        >
            <div
                v-if="!assignedProfessional"
                class="text-sm text-muted-foreground"
            >
                Amada Vida coordinará tu primera cita. Después podrás reservar
                con tu profesional asignado.
            </div>
            <p v-else class="text-sm font-medium">
                Profesional asignado · {{ assignedProfessional }}
            </p>
            <SessionCoverage
                v-if="patientPackage"
                v-model="form.care_package_id"
                :patient-package="patientPackage"
                public-booking
                :error="form.errors.care_package_id"
            />
            <InputError :message="form.errors.professional_id" />

            <div
                v-if="assignedProfessional"
                class="grid gap-6 border-t pt-5 lg:grid-cols-2"
            >
                <div class="grid content-start gap-3">
                    <ScheduleCalendar
                        v-model="filters.date"
                        v-model:month="month"
                        :today="today"
                        :min-date="today"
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
                                >{{
                                    form.first_contact
                                        ? 'Motivo de consulta'
                                        : 'Motivo de la sesión'
                                }}
                                (obligatorio)</Label
                            >
                            <textarea
                                id="booking-reason"
                                required
                                v-model="form.reason"
                                rows="3"
                                maxlength="1000"
                                :aria-invalid="Boolean(form.errors.reason)"
                                aria-describedby="booking-reason-hint booking-reason-error"
                                class="w-full rounded-md border border-input bg-background px-3 py-2 text-base focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            />
                            <p
                                id="booking-reason-hint"
                                class="text-sm text-muted-foreground"
                            >
                                Describe brevemente el motivo, elige un horario
                                y pulsa Reservar para revisar la cita.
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
                                :variant="
                                    form.starts_at === slot.start
                                        ? 'default'
                                        : 'outline'
                                "
                                class="min-h-11 font-mono tabular-nums"
                                :aria-pressed="form.starts_at === slot.start"
                                :aria-label="`Seleccionar horario de ${slot.start.slice(11)} a ${slot.end.slice(11)}`"
                                @click="form.starts_at = slot.start"
                            >
                                <span
                                    >{{ slot.start.slice(11) }} –
                                    {{ slot.end.slice(11) }}</span
                                >
                            </Button>
                        </div>
                    </div>
                    <div
                        v-if="
                            !filters.processing &&
                            (nextAvailableDate || slots.length)
                        "
                        class="flex flex-col gap-2 md:flex-row md:flex-wrap md:justify-end"
                    >
                        <Button
                            v-if="nextAvailableDate"
                            type="button"
                            variant="outline"
                            class="min-h-11 w-full md:w-auto"
                            @click="selectNextAvailableDate"
                        >
                            Consultar {{ describeDate(nextAvailableDate) }}
                        </Button>
                        <Button
                            v-if="slots.length"
                            type="button"
                            class="min-h-11 w-full md:w-auto"
                            :disabled="!canReviewSession"
                            @click="bookingConfirmationOpen = true"
                        >
                            Reservar
                        </Button>
                    </div>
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

        <component
            :is="isMobile ? Sheet : Dialog"
            v-if="customer"
            :open="bookingConfirmationOpen"
            @update:open="
                (open) => {
                    if (!form.processing) bookingConfirmationOpen = open;
                }
            "
        >
            <component
                :is="isMobile ? SheetContent : DialogContent"
                v-bind="
                    isMobile ? { side: 'bottom' } : { showCloseButton: false }
                "
                :class="
                    isMobile
                        ? 'max-h-[85dvh] gap-4 overflow-y-auto rounded-t-xl p-4 pb-[max(1rem,env(safe-area-inset-bottom))]'
                        : ''
                "
            >
                <component
                    :is="isMobile ? SheetHeader : DialogHeader"
                    class="p-0 pr-8"
                >
                    <component
                        :is="isMobile ? SheetTitle : DialogTitle"
                        class="text-xl leading-snug font-semibold text-foreground"
                    >
                        Confirmar solicitud de cita
                    </component>
                </component>
                <dl v-if="selectedSlot" class="grid gap-3 text-foreground">
                    <div v-if="selectedProfessional">
                        <dt class="text-sm">Profesional</dt>
                        <dd class="text-base font-semibold">
                            {{ selectedProfessional.name }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm">Fecha y hora de Quito</dt>
                        <dd class="text-xl leading-snug font-semibold">
                            {{ describeDate(selectedSlot.start.slice(0, 10)) }}
                        </dd>
                        <dd
                            class="mt-1 font-mono text-lg font-semibold tabular-nums"
                        >
                            {{ selectedSlot.start.slice(11) }} –
                            {{ selectedSlot.end.slice(11) }}
                        </dd>
                    </div>
                </dl>
                <component
                    :is="isMobile ? SheetDescription : DialogDescription"
                    class="grid gap-1 rounded-lg bg-muted p-4 text-base leading-relaxed text-foreground"
                >
                    <template v-if="form.care_package_id">
                        <strong class="text-lg leading-snug"
                            >Sesión del paquete</strong
                        >
                        <span
                            >Se confirmará la cita y se reservará una sesión del
                            paquete. El cargo se registra cuando el profesional
                            marque que la sesión se realizó.</span
                        >
                    </template>
                    <template v-else>
                        <strong class="text-lg leading-snug"
                            >Apartado por 12 horas</strong
                        >
                        <span
                            >La cita se confirma al verificar el pago. Si el
                            plazo vence, el horario se libera.</span
                        >
                    </template>
                </component>
                <DialogFooter
                    class="max-md:flex-col-reverse [&>button]:max-md:w-full"
                >
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="form.processing"
                        @click="bookingConfirmationOpen = false"
                    >
                        Volver a elegir
                    </Button>
                    <Button
                        type="button"
                        :disabled="
                            form.processing ||
                            !selectedSlot ||
                            filters.processing
                        "
                        @click="save()"
                    >
                        {{
                            form.processing
                                ? 'Guardando…'
                                : form.care_package_id
                                  ? 'Confirmar cita con paquete'
                                  : 'Confirmar y apartar horario'
                        }}
                    </Button>
                </DialogFooter>
            </component>
        </component>

        <form
            novalidate
            v-if="!customer && requesting"
            class="grid gap-4"
            @submit.prevent="reviewInternalAppointment"
        >
            <div v-if="!intake" class="grid gap-2">
                <Label for="appointment-type">Tipo de cita</Label>
                <Select
                    :model-value="
                        form.first_contact ? 'first-contact' : 'session'
                    "
                    @update:model-value="
                        (value) => {
                            form.first_contact = value === 'first-contact';
                            form.reset('care_package_id', 'starts_at');
                            form.clearErrors();
                        }
                    "
                >
                    <SelectTrigger id="appointment-type" class="w-full"
                        ><SelectValue
                    /></SelectTrigger>
                    <SelectContent>
                        <SelectItem value="session">Sesión regular</SelectItem>
                        <SelectItem value="first-contact"
                            >Primer contacto</SelectItem
                        >
                    </SelectContent>
                </Select>
            </div>
            <div v-if="interviewBooking" class="grid gap-2">
                <p v-if="intake" class="font-semibold">{{ intake.name }}</p>
                <Alert>
                    <Info aria-hidden="true" />
                    <AlertDescription>
                        {{
                            interviewPrice === null
                                ? 'La tarifa de la entrevista no está disponible.'
                                : interviewPrice === '0.00'
                                  ? 'Entrevista sin costo. El horario se confirma al guardar.'
                                  : `Entrevista de USD ${interviewPrice}. Al guardar, el horario se aparta por 12 horas para confirmar el pago.`
                        }}
                    </AlertDescription>
                </Alert>
                <InputError :message="form.errors.intake_request_id" />
            </div>
            <fieldset v-if="form.first_contact && !intake" class="grid gap-3">
                <legend class="mb-2 font-semibold">
                    Datos del solicitante
                </legend>
                <div
                    v-for="field in contactFields"
                    :key="field.key"
                    class="grid gap-2"
                >
                    <Label :for="`appointment-contact-${field.key}`">{{
                        field.label
                    }}</Label>
                    <Input
                        :id="`appointment-contact-${field.key}`"
                        v-model="form.contact[field.key]"
                        :type="field.type"
                        :autocomplete="field.autocomplete"
                    />
                    <InputError
                        :message="form.errors[`contact.${field.key}`]"
                    />
                </div>
                <label class="flex items-start gap-2 text-sm">
                    <input
                        v-model="form.contact.accepts_data_use"
                        type="checkbox"
                        class="mt-0.5 size-4 shrink-0 accent-primary"
                    />
                    La persona autorizó el uso de sus datos para responder a su
                    solicitud y coordinar la entrevista inicial.
                </label>
                <InputError
                    :message="form.errors['contact.accepts_data_use']"
                />
            </fieldset>
            <div v-if="!professional" class="grid gap-2">
                <Label for="appointment-professional"
                    >Profesional de la cita</Label
                >
                <Select v-model="form.professional_id" required>
                    <SelectTrigger id="appointment-professional" class="w-full"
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
            <div v-if="!interviewBooking" class="grid gap-2">
                <Label for="appointment-client">Paciente</Label>
                <Select v-model="form.client_id" required>
                    <SelectTrigger id="appointment-client" class="w-full"
                        ><SelectValue placeholder="Selecciona un paciente"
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
            <SessionCoverage
                v-if="!interviewBooking && patientPackage"
                v-model="form.care_package_id"
                :patient-package="patientPackage"
                :error="form.errors.care_package_id"
            />

            <div class="grid gap-5 border-y py-4 lg:grid-cols-2">
                <ScheduleCalendar
                    v-model="filters.date"
                    v-model:month="month"
                    :today="today"
                    :min-date="today"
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
                                class="grid min-h-11 place-items-center rounded-md border px-3 font-mono text-sm peer-checked:border-primary peer-checked:bg-accent peer-focus-visible:ring-2"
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
            <div v-if="!intake" class="grid w-full min-w-0 gap-2">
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
                    class="w-full rounded-md border border-input bg-background px-3 py-2 text-base focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                />
                <InputError
                    id="internal-reason-error"
                    :message="form.errors.reason"
                />
            </div>
            <div class="grid gap-2 md:flex md:items-center">
                <Button
                    type="submit"
                    class="min-h-11"
                    :disabled="form.processing || validating"
                >
                    {{
                        interviewBooking
                            ? interviewPrice === '0.00'
                                ? 'Confirmar entrevista'
                                : 'Apartar entrevista'
                            : assistant
                              ? 'Guardar'
                              : 'Registrar cita'
                    }}
                </Button>
                <Sheet
                    v-if="
                        assistant && !interviewBooking && !form.care_package_id
                    "
                    v-model:open="confirmPaymentOpen"
                >
                    <SheetTrigger as-child>
                        <Button
                            type="button"
                            variant="outline"
                            class="min-h-11"
                            :disabled="form.processing"
                        >
                            Guardar y confirmar pago
                        </Button>
                    </SheetTrigger>
                    <PaymentSheetContent
                        title="Guardar y confirmar pago"
                        description="La cita quedará confirmada de inmediato."
                    >
                        <form
                            novalidate
                            class="grid gap-3"
                            @submit.prevent="save(true)"
                        >
                            <Alert>
                                <Info aria-hidden="true" />
                                <AlertDescription
                                    >Usa esta opción si ya comprobaste el
                                    pago.</AlertDescription
                                >
                            </Alert>
                            <AppointmentTransferFields
                                v-model:bank="form.bank"
                                v-model:paid-on="form.paid_on"
                                v-model:voucher="form.voucher"
                                v-model:receipt="form.receipt"
                                :errors="form.errors"
                                optional-receipt
                            />
                            <Button
                                type="submit"
                                class="min-h-11 w-full"
                                :disabled="form.processing"
                            >
                                Guardar y confirmar pago
                            </Button>
                        </form>
                    </PaymentSheetContent>
                </Sheet>
                <Button v-if="professional" as-child variant="outline"
                    ><Link :href="calendar()">Volver a la agenda</Link></Button
                >
            </div>
        </form>
        <InputError :message="confirmationError" />
        <ManagementConfirmation
            :action="action"
            @confirm="confirm"
            @cancel="cancel"
        />

        <section
            v-if="!requesting && (customer || assistant || professionalId)"
            class="grid gap-3"
        >
            <DataTable
                :data="props.appointments"
                :row-href="(row) => appointmentDetail(row.id)"
                :columns="appointmentColumns"
                :column-widths="appointmentColumnWidths"
                :column-alignments="{ actions: 'right' }"
                :filters="appointmentFilters"
                :remote-filters="remoteAppointmentFilters"
                @update:remote-filters="updateAppointmentFilters"
                search-label="Buscar citas"
                empty-message="Todavía no hay citas para mostrar."
            >
                <template #actions="{ row: appointment }">
                    <AppointmentRowActions
                        :appointment="appointment"
                        :mode="props.mode"
                        @change="
                            (operation) =>
                                openListChange(appointment, operation)
                        "
                        @receipt="openListReceipt(appointment)"
                        @payment="openListPayment(appointment)"
                    />
                </template>
                <template #mobile="{ rows }">
                    <ul>
                        <MobileTableRow
                            v-for="appointment in rows"
                            :key="appointment.id"
                            :href="appointmentDetail(appointment.id)"
                            :title="appointment.name"
                            :status="
                                appointment.attendance
                                    ? appointment.attendance === 'attended'
                                        ? 'Realizada'
                                        : 'No realizada'
                                    : professional
                                      ? professionalAppointmentStatus(
                                            appointment.status,
                                        )
                                      : appointmentStatusLabel(
                                            appointment.status,
                                            appointment.has_transfer,
                                        )
                            "
                            :compact-status="
                                !professional &&
                                appointment.has_transfer &&
                                isPaymentPending(appointment.status)
                                    ? 'En revisión'
                                    : undefined
                            "
                            :subtitle="
                                [
                                    appointment.professional_name,
                                    appointment.is_initial_interview
                                        ? 'Primer contacto'
                                        : null,
                                ]
                                    .filter(Boolean)
                                    .join(' · ')
                            "
                            :metadata="
                                describeShortMoment(appointment.starts_at)
                            "
                            :trailing="
                                !professional &&
                                appointment.held_until &&
                                isPaymentPending(appointment.status)
                                    ? `Vence ${describeShortMoment(appointment.held_until)}`
                                    : undefined
                            "
                        >
                            <template #icon>
                                <AppointmentStatusIcon
                                    :status="appointment.status"
                                    icon-only
                                />
                            </template>
                        </MobileTableRow>
                    </ul>
                </template>
            </DataTable>
            <AppointmentChangeActions
                v-if="listChangeOpen && selectedChange"
                v-model:open="listChangeOpen"
                :appointment-id="selectedChange.appointment.id"
                :current-start="selectedChange.appointment.starts_at"
                :payment-status="
                    selectedChange.appointment.paymentStatusForChange
                "
                :operation="selectedChange.operation"
                :allow-same-day="assistant"
                :outstanding-balance="
                    selectedChange.appointment.has_outstanding_balance
                "
                :payment-pending="
                    Boolean(selectedChange.appointment.held_until)
                "
            />
            <AppointmentReceiptSheet
                v-if="listReceiptOpen && selectedReceipt"
                v-model:open="listReceiptOpen"
                :appointment-id="selectedReceipt.id"
                :is-pdf="selectedReceipt.receipt_is_pdf"
            />
            <AppointmentPaymentSheet
                v-if="selectedPayment"
                :key="selectedPayment.id"
                v-model:open="listPaymentOpen"
                :appointment-id="selectedPayment.id"
                :can-confirm="assistant"
                :verifying="selectedPayment.has_transfer"
                :receipt="{
                    has_receipt: selectedPayment.has_receipt,
                    is_pdf: selectedPayment.receipt_is_pdf,
                }"
                from="appointment-list"
            />
        </section>
    </section>
</template>
