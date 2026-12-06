<script setup lang="ts">
import { Head, setLayoutProps, useForm } from '@inertiajs/vue3';
import {
    CalendarDays,
    ChevronDown,
    CircleAlert,
    Clock3,
    Info,
} from '@lucide/vue';
import { computed, onMounted, ref, watch } from 'vue';
import {
    AccordionContent,
    AccordionHeader,
    AccordionItem,
    AccordionRoot,
    AccordionTrigger,
} from 'reka-ui';
import ManagementConfirmation from '@/components/ManagementConfirmation.vue';
import { useManagementConfirmation } from '@/composables/useManagementConfirmation';
import AppointmentChangeActions from '@/components/AppointmentChangeActions.vue';
import AppointmentIntakeContext from '@/components/AppointmentIntakeContext.vue';
import AppointmentReceiptSheet from '@/components/AppointmentReceiptSheet.vue';
import AppointmentStatusIcon from '@/components/AppointmentStatusIcon.vue';
import AppointmentPaymentSheet from '@/components/AppointmentPaymentSheet.vue';
import InputError from '@/components/InputError.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { SheetTrigger } from '@/components/ui/sheet';
import { interviewOutcomes, type InterviewOutcome } from '@/types/intake';
import { accountRoles } from '@/lib/adminUsers';
import { describeCompactDate, describeCompactMoment } from '@/lib/localDate';
import {
    paypalCapture,
    paypalStart,
    concludeInterview,
    referClient,
    showAppointment,
    showInternalAppointment,
} from '@/routes/agenda';
import {
    describeSessionTime,
    isPaymentPending,
    type AppointmentEntry,
} from '@/types/appointments';

const props = defineProps<{
    appointment: AppointmentEntry & {
        reason: string | null;
        intake_contact: {
            email: string;
            whatsapp: string;
        } | null;
        reason_recorded_at: string | null;
        payment_updated_at: string | null;
        transfer: {
            bank: string;
            paid_on: string;
            voucher: string;
            is_pdf: boolean;
            has_receipt: boolean;
        } | null;
        payment_reference: string | null;
        payment_verified_at: string | null;
        interview_price?: string | null;
    };
    mode: 'applicant' | 'assistant' | 'professional';
    backLabel: string;
    backUrl: string;
    openPaymentForm: boolean;
    referralOptions: { id: number; name: string }[];
    canConcludeInterview: boolean;
    reschedulingHistory: {
        id: number;
        actor: string | null;
        role: keyof typeof accountRoles | null;
        reason: string | null;
        changedAt: string;
        previousStart: string;
        previousEnd: string;
        newStart: string;
        newEnd: string;
    }[];
    canChangeAppointment: boolean;
    canCancelAppointment: boolean;
    paymentStatusForChange: 'verified' | 'waived' | 'unverified';
    outsideChangeWindow: boolean;
    interviewConclusion: {
        outcome: InterviewOutcome;
        concluded_at: string | null;
        referral: string | null;
        note?: string | null;
    } | null;
    paypal: {
        enabled: boolean;
        returning: boolean;
        amount: string | null;
        status:
            | 'created'
            | 'processing'
            | 'pending'
            | 'denied'
            | 'completed'
            | null;
        applied: boolean;
    };
}>();

setLayoutProps({
    breadcrumbs: [
        { title: props.backLabel, href: props.backUrl },
        {
            title: 'Detalle de cita',
            href: (props.mode === 'applicant'
                ? showAppointment
                : showInternalAppointment)(props.appointment.id),
        },
    ],
    headerDescription: 'Hora de Quito (UTC−5)',
});

const prioritizeIntakeName = computed(
    () =>
        props.mode === 'professional' && props.appointment.is_initial_interview,
);

const showIntakeContextAbove = computed(
    () =>
        props.appointment.is_initial_interview &&
        Boolean(props.appointment.intake_contact) &&
        !props.interviewConclusion,
);

function describeSchedule(start: string, end: string) {
    return start.slice(0, 10) === end.slice(0, 10)
        ? `${describeCompactDate(start.slice(0, 10))} · ${describeSessionTime(start, end)}`
        : `${describeCompactMoment(start)} – ${describeCompactMoment(end)}`;
}

const sections = computed(() =>
    [
        {
            id: 'rescheduling',
            title: 'Historial de reprogramaciones',
            date: props.reschedulingHistory[0]?.changedAt,
            visible: props.reschedulingHistory.length > 0,
        },
        {
            id: 'payment',
            title: 'Pago',
            date: props.appointment.payment_updated_at,
            visible:
                (props.mode !== 'professional' &&
                    (isPaymentPending(props.appointment.status) ||
                        Boolean(props.appointment.interview_price))) ||
                Boolean(
                    props.appointment.payment_verified_at ||
                    props.appointment.transfer ||
                    props.paypal.status,
                ),
        },
        {
            id: 'conclusion',
            title: 'Conclusión de la entrevista',
            date: props.interviewConclusion?.concluded_at,
            visible: Boolean(
                props.interviewConclusion ||
                (props.mode === 'professional' &&
                    props.appointment.is_initial_interview),
            ),
        },
        {
            id: 'referral',
            title: 'Derivar cliente',
            date: null,
            visible:
                !props.appointment.is_initial_interview &&
                props.mode === 'professional',
        },
        {
            id: 'reason',
            title: props.appointment.is_initial_interview
                ? 'Primera entrevista'
                : 'Motivo de consulta',
            date: props.appointment.reason_recorded_at,
            visible: !showIntakeContextAbove.value,
        },
    ]
        .filter((entry) => entry.visible)
        .sort((a, b) => (b.date ?? '').localeCompare(a.date ?? '')),
);
const latestSection = computed(() =>
    props.openPaymentForm || props.paypal.returning
        ? 'payment'
        : sections.value[0]?.id,
);
const expandedSection = ref(latestSection.value);
watch(latestSection, (section) => {
    expandedSection.value = section;
});

const changeOpen = ref(false);
const receiptOpen = ref(false);
const changeOperation = ref<'cancel' | 'reschedule'>('reschedule');
function openChange(operation: 'cancel' | 'reschedule') {
    changeOperation.value = operation;
    changeOpen.value = true;
}
const transferOpen = ref(props.openPaymentForm && !props.paypal.enabled);
const paypalForm = useForm<{ paypal?: string }>({});
const awaitingPayPal = computed(
    () =>
        props.paypal.status === 'processing' ||
        props.paypal.status === 'pending',
);
const paypalNeedsReview = computed(
    () => props.paypal.status === 'completed' && !props.paypal.applied,
);

function startPayPal() {
    paypalForm.post(paypalStart.url(props.appointment.id), {
        preserveScroll: true,
    });
}

function checkPayPal() {
    paypalForm.post(paypalCapture.url(props.appointment.id), {
        preserveScroll: true,
    });
}

onMounted(() => {
    if (props.paypal.enabled && props.paypal.returning) checkPayPal();
});
const confirmationOpen = ref(false);
const conclusion = useForm({
    outcome: '' as InterviewOutcome | '',
    referral_id: '',
    note: '',
});

const {
    action,
    validating,
    error: confirmationError,
    review,
    confirm,
    cancel,
} = useManagementConfirmation();

function reviewConclusion() {
    void review(
        {
            title: 'Registrar conclusión',
            description:
                'Se guardará el resultado de la entrevista. La asistente verá el resultado operativo.',
            apply: saveConclusion,
        },
        {
            url: concludeInterview.url(props.appointment.id),
            method: 'post',
            data: () => conclusion.data(),
            setErrors: (errors) => conclusion.clearErrors().setError(errors),
        },
    );
}

function saveConclusion() {
    conclusion.post(concludeInterview.url(props.appointment.id), {
        preserveScroll: true,
        onSuccess: () => conclusion.reset(),
    });
}

const referral = useForm({ target_professional_id: '' });

function reviewReferral() {
    void review(
        {
            title: 'Confirmar derivación',
            description:
                'El profesional seleccionado atenderá las nuevas citas del cliente.',
            apply: submitReferral,
        },
        {
            url: referClient.url(props.appointment.id),
            method: 'patch',
            data: () => referral.data(),
            setErrors: (errors) => referral.clearErrors().setError(errors),
        },
    );
}

function submitReferral() {
    referral.patch(referClient.url(props.appointment.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <section class="mx-auto grid w-full max-w-3xl gap-6 p-4 sm:p-6">
        <Head title="Detalle de cita" />
        <h1 class="sr-only">Detalle de cita</h1>
        <header class="grid gap-4">
            <div class="flex min-w-0 items-center gap-2">
                <Badge
                    v-if="appointment.is_initial_interview"
                    variant="secondary"
                >
                    Primer contacto
                </Badge>
                <AppointmentStatusIcon
                    :status="appointment.status"
                    :has-transfer="appointment.has_transfer"
                    :operational="mode === 'professional'"
                    show-label
                />
            </div>
            <div class="grid gap-2">
                <h2
                    v-if="prioritizeIntakeName"
                    class="text-xl leading-tight font-semibold wrap-anywhere sm:text-2xl"
                >
                    {{ appointment.name }}
                </h2>
                <div
                    :class="
                        prioritizeIntakeName
                            ? 'flex flex-wrap items-center gap-x-4 gap-y-2 text-muted-foreground'
                            : 'grid gap-2'
                    "
                >
                    <component
                        :is="prioritizeIntakeName ? 'p' : 'h2'"
                        class="flex items-start gap-2"
                        :class="
                            prioritizeIntakeName
                                ? 'text-sm font-medium'
                                : 'text-xl leading-tight font-semibold sm:text-2xl'
                        "
                    >
                        <CalendarDays
                            class="mt-0.5 shrink-0 text-primary"
                            :class="prioritizeIntakeName ? 'size-4' : 'size-5'"
                            aria-hidden="true"
                        />
                        <time :datetime="appointment.starts_at">
                            {{
                                describeCompactDate(
                                    appointment.starts_at.slice(0, 10),
                                )
                            }}
                        </time>
                    </component>
                    <p
                        class="flex items-center gap-2 text-sm font-medium text-muted-foreground"
                    >
                        <Clock3 class="size-4 shrink-0" aria-hidden="true" />
                        {{
                            describeSessionTime(
                                appointment.starts_at,
                                appointment.ends_at,
                            )
                        }}
                    </p>
                </div>
            </div>
            <dl
                v-if="!prioritizeIntakeName || appointment.professional_name"
                class="grid gap-3 border-t pt-4 text-sm sm:grid-cols-2"
            >
                <div v-if="!prioritizeIntakeName">
                    <dt class="text-muted-foreground">
                        {{
                            mode === 'applicant'
                                ? 'Profesional'
                                : appointment.is_initial_interview
                                  ? 'Solicitante'
                                  : 'Cliente'
                        }}
                    </dt>
                    <dd class="font-medium wrap-anywhere">
                        {{ appointment.name }}
                    </dd>
                </div>
                <div v-if="appointment.professional_name">
                    <dt class="text-muted-foreground">Profesional</dt>
                    <dd class="font-medium wrap-anywhere">
                        {{ appointment.professional_name }}
                    </dd>
                </div>
            </dl>
        </header>
        <div
            v-if="canChangeAppointment || canCancelAppointment"
            class="grid gap-2 sm:flex"
        >
            <p
                v-if="mode === 'applicant' && outsideChangeWindow"
                class="text-sm text-muted-foreground"
            >
                El plazo de 24 horas terminó. Contacta a Amada Vida si necesitas
                cambiar tu cita.
            </p>
            <template v-else>
                <Button
                    v-if="canChangeAppointment"
                    variant="outline"
                    class="min-h-11"
                    @click="openChange('reschedule')"
                    >Reprogramar cita</Button
                >
                <Button
                    v-if="canCancelAppointment"
                    variant="outline"
                    class="min-h-11"
                    @click="openChange('cancel')"
                    >Cancelar cita</Button
                >
            </template>
        </div>
        <AppointmentChangeActions
            v-if="changeOpen"
            v-model:open="changeOpen"
            :appointment-id="appointment.id"
            :current-start="appointment.starts_at"
            :payment-status="paymentStatusForChange"
            :operation="changeOperation"
            :payment-pending="isPaymentPending(appointment.status)"
        />
        <section
            v-if="showIntakeContextAbove && appointment.intake_contact"
            aria-labelledby="initial-interview-heading"
            class="grid gap-3"
        >
            <h2 id="initial-interview-heading" class="text-lg font-semibold">
                Primera entrevista
            </h2>
            <AppointmentIntakeContext
                :reason="appointment.reason"
                :contact="appointment.intake_contact"
            />
        </section>

        <AccordionRoot
            v-model="expandedSection"
            type="single"
            collapsible
            class="divide-y border-y"
        >
            <AccordionItem
                v-for="section in sections"
                :key="section.id"
                :value="section.id"
            >
                <AccordionHeader>
                    <AccordionTrigger
                        class="group flex w-full items-start justify-between gap-3 py-4 text-left focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <span
                            class="flex min-w-0 flex-wrap items-baseline gap-x-3 gap-y-1"
                        >
                            <span class="text-base font-semibold">{{
                                section.title
                            }}</span>
                            <time
                                v-if="section.date"
                                :datetime="section.date"
                                class="text-xs text-muted-foreground"
                            >
                                {{ describeCompactMoment(section.date) }}
                            </time>
                        </span>
                        <ChevronDown
                            class="size-4 shrink-0 text-muted-foreground group-data-[state=open]:rotate-180"
                            aria-hidden="true"
                        />
                    </AccordionTrigger>
                </AccordionHeader>
                <AccordionContent
                    v-if="section.id === 'rescheduling'"
                    class="pb-4"
                >
                    <ol class="divide-y">
                        <li
                            v-for="change in reschedulingHistory"
                            :key="change.id"
                            class="grid gap-2 py-3 text-sm"
                        >
                            <p class="font-semibold">
                                {{ change.actor ?? 'Cuenta sin identificar'
                                }}<span
                                    v-if="change.role"
                                    class="font-normal text-muted-foreground"
                                >
                                    · {{ accountRoles[change.role] }}</span
                                >
                            </p>
                            <time
                                :datetime="change.changedAt"
                                class="text-xs text-muted-foreground"
                                >{{
                                    describeCompactMoment(change.changedAt)
                                }}</time
                            >
                            <dl
                                class="grid gap-1 sm:grid-cols-[auto_1fr] sm:gap-x-3"
                            >
                                <dt class="text-muted-foreground">
                                    Horario anterior
                                </dt>
                                <dd>
                                    {{
                                        describeSchedule(
                                            change.previousStart,
                                            change.previousEnd,
                                        )
                                    }}
                                </dd>
                                <dt class="text-muted-foreground">
                                    Nuevo horario
                                </dt>
                                <dd>
                                    {{
                                        describeSchedule(
                                            change.newStart,
                                            change.newEnd,
                                        )
                                    }}
                                </dd>
                                <dt class="text-muted-foreground">Motivo</dt>
                                <dd class="wrap-anywhere whitespace-pre-wrap">
                                    {{
                                        change.reason ?? 'Sin motivo registrado'
                                    }}
                                </dd>
                            </dl>
                        </li>
                    </ol>
                </AccordionContent>
                <AccordionContent
                    v-if="section.id === 'payment'"
                    class="grid gap-4 pt-2 pb-4"
                >
                    <p v-if="appointment.interview_price" class="text-sm">
                        {{
                            appointment.interview_price === '0.00'
                                ? 'Entrevista sin costo'
                                : `Tarifa de la entrevista · USD ${appointment.interview_price}`
                        }}
                    </p>
                    <Alert
                        v-if="
                            appointment.status === 'expired' &&
                            appointment.transfer
                        "
                    >
                        <CircleAlert aria-hidden="true" />
                        <AlertTitle>El apartado venció</AlertTitle>
                        <AlertDescription
                            >El equipo de Amada Vida debe revisar la
                            transferencia.</AlertDescription
                        >
                    </Alert>
                    <Alert v-if="paypalNeedsReview">
                        <CircleAlert aria-hidden="true" />
                        <AlertTitle>Pago de PayPal en revisión</AlertTitle>
                        <AlertDescription
                            >PayPal confirmó el cobro. Amada Vida debe revisar
                            el pago antes de asignar una cita.</AlertDescription
                        >
                    </Alert>
                    <Alert v-else-if="awaitingPayPal">
                        <Info aria-hidden="true" />
                        <AlertTitle>Pago de PayPal en proceso</AlertTitle>
                        <AlertDescription
                            >La cita se confirmará cuando PayPal complete el
                            pago y el apartado siga vigente.</AlertDescription
                        >
                    </Alert>
                    <Alert v-else-if="paypal.status === 'denied'">
                        <CircleAlert aria-hidden="true" />
                        <AlertTitle>PayPal no completó el pago</AlertTitle>
                        <AlertDescription
                            >Si el apartado sigue vigente, puedes registrar una
                            transferencia.</AlertDescription
                        >
                    </Alert>
                    <p v-else-if="paypal.applied" class="text-sm font-medium">
                        Pago con PayPal · USD {{ paypal.amount }}
                    </p>
                    <Button
                        v-if="paypal.enabled && awaitingPayPal"
                        type="button"
                        variant="outline"
                        class="min-h-11 w-full md:w-fit"
                        :disabled="paypalForm.processing"
                        @click="checkPayPal"
                    >
                        Consultar pago de PayPal
                    </Button>
                    <InputError :message="paypalForm.errors.paypal" />
                    <p
                        v-if="
                            appointment.status === 'held' &&
                            appointment.held_until
                        "
                        class="flex items-center gap-2 text-sm text-muted-foreground"
                    >
                        <Clock3 class="size-4 shrink-0" aria-hidden="true" />
                        El apartado vence el
                        {{ describeCompactMoment(appointment.held_until) }}.
                    </p>
                    <div v-if="appointment.transfer" class="grid gap-3">
                        <dl class="grid gap-2 text-sm">
                            <div>
                                <dt class="text-muted-foreground">Banco</dt>
                                <dd class="wrap-anywhere">
                                    {{ appointment.transfer.bank }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-muted-foreground">
                                    Fecha de la transferencia
                                </dt>
                                <dd>
                                    {{
                                        describeCompactDate(
                                            appointment.transfer.paid_on,
                                        )
                                    }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-muted-foreground">
                                    Número de voucher
                                </dt>
                                <dd class="wrap-anywhere">
                                    {{ appointment.transfer.voucher }}
                                </dd>
                            </div>
                        </dl>
                        <p
                            v-if="!appointment.transfer.has_receipt"
                            class="text-sm text-muted-foreground"
                        >
                            Sin comprobante adjunto.
                        </p>
                        <Button
                            v-if="appointment.transfer.has_receipt"
                            type="button"
                            variant="outline"
                            class="min-h-11 w-full sm:w-fit"
                            @click="receiptOpen = true"
                        >
                            Ver comprobante
                        </Button>
                        <AppointmentReceiptSheet
                            v-if="receiptOpen"
                            v-model:open="receiptOpen"
                            :appointment-id="appointment.id"
                            :is-pdf="appointment.transfer.is_pdf"
                        />
                    </div>
                    <dl
                        v-if="appointment.payment_verified_at"
                        class="grid gap-3 text-sm"
                    >
                        <div>
                            <dt class="text-muted-foreground">
                                Pago confirmado el
                            </dt>
                            <dd>
                                {{
                                    describeCompactMoment(
                                        appointment.payment_verified_at,
                                    )
                                }}
                            </dd>
                        </div>
                        <div
                            v-if="
                                appointment.payment_reference &&
                                !appointment.transfer
                            "
                        >
                            <dt class="text-muted-foreground">
                                Número de voucher
                            </dt>
                            <dd class="wrap-anywhere">
                                {{ appointment.payment_reference }}
                            </dd>
                        </div>
                    </dl>
                    <div
                        v-else-if="
                            mode !== 'professional' &&
                            isPaymentPending(appointment.status) &&
                            !awaitingPayPal &&
                            !paypalNeedsReview &&
                            (!appointment.transfer || mode === 'assistant')
                        "
                        class="grid gap-2 md:flex md:items-center"
                    >
                        <AppointmentPaymentSheet
                            v-if="!appointment.transfer"
                            v-model:open="transferOpen"
                            :appointment-id="appointment.id"
                            :can-confirm="mode === 'assistant'"
                            :from="
                                backLabel === 'Pagos' ? 'payments' : undefined
                            "
                        >
                            <SheetTrigger as-child>
                                <Button
                                    type="button"
                                    variant="outline"
                                    class="min-h-11 w-full md:w-fit"
                                >
                                    Registrar transferencia bancaria
                                </Button>
                            </SheetTrigger>
                        </AppointmentPaymentSheet>
                        <Button
                            v-if="
                                paypal.enabled &&
                                appointment.status === 'held' &&
                                paypal.status !== 'denied'
                            "
                            type="button"
                            variant="outline"
                            class="min-h-11 w-full md:w-fit"
                            :disabled="paypalForm.processing"
                            @click="startPayPal"
                        >
                            Pagar USD {{ paypal.amount }} con PayPal
                        </Button>
                        <AppointmentPaymentSheet
                            v-if="mode === 'assistant'"
                            v-model:open="confirmationOpen"
                            :appointment-id="appointment.id"
                            :receipt="appointment.transfer"
                            verifying
                        >
                            <SheetTrigger as-child>
                                <Button
                                    type="button"
                                    variant="outline"
                                    :disabled="!appointment.transfer"
                                    class="min-h-11 w-full md:w-fit"
                                >
                                    Confirmar pago
                                </Button>
                            </SheetTrigger>
                        </AppointmentPaymentSheet>
                    </div>
                </AccordionContent>
                <AccordionContent
                    v-if="section.id === 'conclusion'"
                    class="grid gap-4 pt-2 pb-4"
                >
                    <dl v-if="interviewConclusion" class="grid gap-3 text-sm">
                        <div>
                            <dt class="text-muted-foreground">Resultado</dt>
                            <dd class="font-medium">
                                {{
                                    interviewOutcomes[
                                        interviewConclusion.outcome
                                    ]
                                }}
                            </dd>
                        </div>
                        <div v-if="interviewConclusion.referral">
                            <dt class="text-muted-foreground">
                                Profesional de la derivación
                            </dt>
                            <dd>{{ interviewConclusion.referral }}</dd>
                        </div>
                        <div v-if="interviewConclusion.concluded_at">
                            <dt class="text-muted-foreground">Registrada el</dt>
                            <dd>
                                {{
                                    describeCompactMoment(
                                        interviewConclusion.concluded_at,
                                    )
                                }}
                            </dd>
                        </div>
                        <div v-if="interviewConclusion.note">
                            <dt class="text-muted-foreground">Nota clínica</dt>
                            <dd class="wrap-anywhere whitespace-pre-wrap">
                                {{ interviewConclusion.note }}
                            </dd>
                        </div>
                    </dl>
                    <p
                        v-else-if="!canConcludeInterview"
                        class="text-sm text-muted-foreground"
                    >
                        Podrás registrar la conclusión cuando termine la
                        entrevista confirmada.
                    </p>
                    <form
                        v-else
                        novalidate
                        class="grid max-w-xl gap-3"
                        @submit.prevent="reviewConclusion"
                    >
                        <div class="grid gap-1.5">
                            <Label for="interview-outcome"
                                >Resultado de la entrevista</Label
                            >
                            <Select v-model="conclusion.outcome">
                                <SelectTrigger
                                    id="interview-outcome"
                                    class="w-full"
                                >
                                    <SelectValue
                                        placeholder="Selecciona el resultado"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="(
                                            label, value
                                        ) in interviewOutcomes"
                                        :key="value"
                                        :value="value"
                                        :disabled="
                                            value === 'refer' &&
                                            !referralOptions.length
                                        "
                                    >
                                        {{ label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="conclusion.errors.outcome" />
                        </div>
                        <div
                            v-if="conclusion.outcome === 'refer'"
                            class="grid gap-1.5"
                        >
                            <Label for="interview-referral"
                                >Profesional de la derivación</Label
                            >
                            <Select v-model="conclusion.referral_id">
                                <SelectTrigger
                                    id="interview-referral"
                                    class="w-full"
                                >
                                    <SelectValue
                                        placeholder="Selecciona otro profesional"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="option in referralOptions"
                                        :key="option.id"
                                        :value="String(option.id)"
                                    >
                                        {{ option.name }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError
                                :message="conclusion.errors.referral_id"
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="interview-note"
                                >Nota clínica (opcional)</Label
                            >
                            <textarea
                                id="interview-note"
                                v-model="conclusion.note"
                                rows="3"
                                maxlength="4000"
                                class="rounded-md border border-input bg-background px-3 py-2 text-base focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            />
                            <InputError :message="conclusion.errors.note" />
                        </div>
                        <Button
                            type="submit"
                            class="min-h-11 w-full sm:w-fit"
                            :disabled="
                                conclusion.processing ||
                                validating ||
                                !conclusion.outcome ||
                                (conclusion.outcome === 'refer' &&
                                    !conclusion.referral_id)
                            "
                        >
                            Registrar conclusión
                        </Button>
                    </form>
                </AccordionContent>
                <AccordionContent
                    v-if="section.id === 'referral'"
                    class="grid gap-4 pt-2 pb-4"
                >
                    <p class="text-sm text-muted-foreground">
                        Las nuevas citas se agendarán con el profesional
                        seleccionado. Las citas existentes conservan su
                        profesional.
                    </p>
                    <p
                        v-if="!referralOptions.length"
                        class="text-sm text-muted-foreground"
                    >
                        La derivación requiere que seas el profesional asignado
                        y que haya otro profesional disponible.
                    </p>
                    <form
                        v-else
                        novalidate
                        class="grid gap-3"
                        @submit.prevent="reviewReferral"
                    >
                        <Label for="target-professional"
                            >Profesional que continuará la atención</Label
                        >
                        <Select v-model="referral.target_professional_id">
                            <SelectTrigger id="target-professional">
                                <SelectValue
                                    placeholder="Selecciona otro profesional"
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="option in referralOptions"
                                    :key="option.id"
                                    :value="String(option.id)"
                                >
                                    {{ option.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError
                            :message="referral.errors.target_professional_id"
                        />
                        <Button
                            type="submit"
                            class="min-h-11 w-full sm:w-fit"
                            :disabled="
                                referral.processing ||
                                validating ||
                                !referral.target_professional_id
                            "
                        >
                            Confirmar derivación
                        </Button>
                    </form>
                </AccordionContent>
                <AccordionContent
                    v-if="section.id === 'reason'"
                    class="grid gap-4 pt-2 pb-4"
                >
                    <AppointmentIntakeContext
                        v-if="appointment.intake_contact"
                        :reason="appointment.reason"
                        :contact="appointment.intake_contact"
                    />
                    <p
                        v-else
                        class="text-sm leading-relaxed wrap-anywhere whitespace-pre-wrap"
                    >
                        {{ appointment.reason || 'Sin motivo registrado' }}
                    </p>
                </AccordionContent>
            </AccordionItem>
        </AccordionRoot>
        <InputError :message="confirmationError" />
        <ManagementConfirmation
            :action="action"
            @confirm="confirm"
            @cancel="cancel"
        />
    </section>
</template>
