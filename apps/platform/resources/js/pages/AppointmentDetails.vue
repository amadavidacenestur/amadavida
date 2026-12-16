<script setup lang="ts">
import { Head, Link, setLayoutProps, useForm } from '@inertiajs/vue3';
import {
    CalendarDays,
    UserPlus,
    CalendarPlus,
    CalendarClock,
    CalendarX,
    FileCheck2,
    Receipt,
    FileSearch,
    CreditCard,
    CircleCheck,
    ChevronDown,
    CircleAlert,
    Clock3,
    Info,
} from '@lucide/vue';
import { computed, onMounted, ref } from 'vue';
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
import PaymentSheetContent from '@/components/PaymentSheetContent.vue';
import { Sheet, SheetTrigger } from '@/components/ui/sheet';
import { interviewOutcomes, type InterviewOutcome } from '@/types/intake';
import { accountRoles } from '@/lib/adminUsers';
import { describeConsentTimestamp } from '@/lib/consentPresentation';
import { describeCompactDate, describeCompactMoment } from '@/lib/localDate';
import {
    paypalCapture,
    paypalStart,
    concludeInterview,
    recordAttendance,
    createPatientFromInterview,
    referClient,
    showAppointment,
    showInternalAppointment,
} from '@/routes/agenda';
import {
    describeSessionTime,
    canPayAppointment,
    type AppointmentEntry,
} from '@/types/appointments';

import ClinicalSectionForm from '@/components/ClinicalSectionForm.vue';
import { appointmentLink } from '@/lib/accountDirectory';
import PatientReferralAction from '@/components/PatientReferralAction.vue';
import ClinicalNoteForm from '@/components/ClinicalNoteForm.vue';
import { updateClinicalSection } from '@/routes/agenda';

type AppointmentChange = {
    id: number;
    actor: string | null;
    role: keyof typeof accountRoles | null;
    reason: string | null;
    changedAt: string;
    previousStart: string;
    previousEnd: string;
    newStart: string | null;
    newEnd: string | null;
};

type AccountRole = keyof typeof accountRoles;
type PaymentEvent = {
    date: string;
    method: 'transfer' | 'paypal' | null;
    actor: AccountRole | null;
};

const props = defineProps<{
    nextSessionClientId: number | null;
    clinical: {
        fields: Record<string, string | null>;
        sections: {
            id: string;
            title: string;
            fields: Record<string, string>;
        }[];
        intakeReason: string | null;
    } | null;
    appointment: AppointmentEntry & {
        reason: string | null;
        intake_contact: {
            email: string;
            whatsapp: string;
        } | null;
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
    canCreatePatient: boolean;
    canRecordAttendance: boolean;
    hasSessionEvolution: boolean;
    createdAt: string;
    creationSource: AccountRole | 'intake' | null;
    creationActor: AccountRole | null;
    creationActorName: string | null;
    paymentRegistration: PaymentEvent | null;
    paymentConfirmation: PaymentEvent | null;
    canReferClient: boolean;
    reschedulingHistory: AppointmentChange[];
    cancellationHistory: AppointmentChange[];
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

function describeSchedule(start: string, end: string) {
    return start.slice(0, 10) === end.slice(0, 10)
        ? `${describeCompactDate(start.slice(0, 10))} · ${describeSessionTime(start, end)}`
        : `${describeCompactMoment(start)} – ${describeCompactMoment(end)}`;
}

const showInterviewConclusion = computed(() =>
    Boolean(
        props.interviewConclusion ||
        (props.mode === 'professional' &&
            props.appointment.is_initial_interview),
    ),
);
const expandedSection = ref(
    showInterviewConclusion.value ? 'conclusion' : undefined,
);
const editingClinicalSection = ref<string | null>(null);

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

const patientProfile = useForm<{ profile?: string }>({});

function reviewPatientProfile() {
    void review({
        title: 'Crear perfil de paciente',
        description:
            'La invitación de activación se enviará al correo indicado. El WhatsApp queda como contacto en la solicitud vinculada.',
        confirmLabel: 'Crear perfil',
        details: [
            { label: 'Nombre completo', value: props.appointment.name },
            {
                label: 'Correo electrónico',
                value:
                    props.appointment.intake_contact?.email || 'Sin registrar',
            },
            {
                label: 'Teléfono / WhatsApp',
                value:
                    props.appointment.intake_contact?.whatsapp ||
                    'Sin registrar',
            },
            ...(props.interviewConclusion?.referral
                ? [
                      {
                          label: 'Profesional de destino',
                          value: props.interviewConclusion.referral,
                      },
                  ]
                : []),
        ],
        apply: () =>
            patientProfile.post(
                createPatientFromInterview.url(props.appointment.id),
                { preserveScroll: true },
            ),
    });
}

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

const timeline = computed(() => {
    const events: {
        id: string;
        title: string;
        date: string;
        icon: typeof CalendarPlus;
        change?: AppointmentChange;
        text?: string;
        payment?: PaymentEvent;
    }[] = [
        {
            id: 'created',
            title: 'Cita registrada',
            icon: CalendarPlus,
            date: props.createdAt,
            text: props.creationSource
                ? {
                      intake: 'Desde una solicitud de primer contacto',
                      assistant: 'Cita directa desde Asistencia',
                      professional: 'Cita directa desde el profesional',
                      applicant: 'Reserva en el portal del cliente',
                      administrator: 'Cita directa desde Administración',
                  }[props.creationSource]
                : 'Origen sin registrar',
        },
        ...props.reschedulingHistory.map((change) => ({
            id: `change-${change.id}`,
            title: 'Cita reprogramada',
            icon: CalendarClock,
            date: change.changedAt,
            change,
        })),
        ...props.cancellationHistory.map((change) => ({
            id: `change-${change.id}`,
            title: 'Cita cancelada',
            icon: CalendarX,
            date: change.changedAt,
            change,
        })),
    ];
    if (props.paymentConfirmation) {
        events.push({
            id: 'payment-confirmed',
            title: 'Pago confirmado',
            icon: CircleCheck,
            date: props.paymentConfirmation.date,
            payment: props.paymentConfirmation,
        });
    }
    if (props.paymentRegistration) {
        events.push({
            id: 'payment-registered',
            title: 'Pago registrado',
            icon: Receipt,
            date: props.paymentRegistration.date,
            payment: props.paymentRegistration,
        });
    }
    if (props.interviewConclusion?.concluded_at) {
        events.push({
            id: 'interview',
            title: 'Conclusión de entrevista registrada',
            icon: FileCheck2,
            date: props.interviewConclusion.concluded_at,
            text: interviewOutcomes[props.interviewConclusion.outcome],
        });
    }
    const tieOrder = [
        'created',
        'payment-registered',
        'payment-confirmed',
        'interview',
    ];
    return events.sort(
        (a, b) =>
            b.date.localeCompare(a.date) ||
            tieOrder.indexOf(b.id) - tieOrder.indexOf(a.id),
    );
});
const expandedEvent = ref(timeline.value[0]?.id);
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
        <section
            aria-labelledby="appointment-reason"
            class="grid gap-3 border-t pt-4"
        >
            <h2 id="appointment-reason" class="text-lg font-semibold">
                {{
                    appointment.is_initial_interview
                        ? 'Primera entrevista'
                        : 'Motivo de la cita'
                }}
            </h2>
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
        </section>

        <AccordionRoot
            v-if="showInterviewConclusion"
            v-model="expandedSection"
            type="single"
            collapsible
            class="divide-y border-y"
        >
            <AccordionItem value="conclusion">
                <AccordionHeader>
                    <AccordionTrigger
                        class="group flex w-full items-start justify-between gap-3 py-4 text-left focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <span
                            class="flex min-w-0 flex-wrap items-baseline gap-x-3 gap-y-1"
                        >
                            <span class="text-base font-semibold"
                                >Conclusión de la entrevista</span
                            >
                            <time
                                v-if="interviewConclusion?.concluded_at"
                                :datetime="interviewConclusion?.concluded_at"
                                class="text-xs text-muted-foreground"
                            >
                                {{
                                    describeCompactMoment(
                                        interviewConclusion?.concluded_at,
                                    )
                                }}
                            </time>
                        </span>
                        <ChevronDown
                            class="size-4 shrink-0 text-muted-foreground group-data-[state=open]:rotate-180"
                            aria-hidden="true"
                        />
                    </AccordionTrigger>
                </AccordionHeader>
                <AccordionContent class="grid gap-4 pt-2 pb-4">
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
                        class="grid w-full gap-3"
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
                            class="min-h-18 w-full flex-col gap-1 whitespace-normal"
                            :disabled="
                                conclusion.processing ||
                                validating ||
                                !conclusion.outcome ||
                                (conclusion.outcome === 'refer' &&
                                    !conclusion.referral_id)
                            "
                        >
                            <FileCheck2 aria-hidden="true" /> Registrar
                            conclusión
                        </Button>
                    </form>
                    <div
                        v-if="canCreatePatient"
                        class="grid auto-rows-[4.5rem] grid-cols-2 gap-2"
                    >
                        <Button
                            type="button"
                            variant="outline"
                            class="h-full w-full flex-col gap-1 whitespace-normal"
                            :disabled="patientProfile.processing"
                            @click="reviewPatientProfile"
                        >
                            <UserPlus aria-hidden="true" /> Crear perfil de
                            paciente
                        </Button>
                    </div>
                    <InputError :message="patientProfile.errors.profile" />
                </AccordionContent>
            </AccordionItem>
        </AccordionRoot>

        <section
            v-if="canRecordAttendance || appointment.attendance"
            class="grid gap-3 border-t pt-4"
            aria-labelledby="session-attendance"
        >
            <h2 id="session-attendance" class="text-lg font-semibold">
                Asistencia a la sesión
            </h2>
            <p v-if="appointment.attendance" class="text-sm font-medium">
                {{
                    appointment.attendance === 'attended'
                        ? 'Sesión realizada'
                        : 'Sesión no realizada'
                }}
            </p>
            <div
                v-if="canRecordAttendance"
                class="grid auto-rows-[4.5rem] grid-cols-2 gap-2"
            >
                <ClinicalNoteForm
                    :patient-name="appointment.name"
                    :appointment-id="appointment.id"
                    :save-url="recordAttendance.url(appointment.id)"
                    :existing-evolution="hasSessionEvolution"
                    :attendance-already-recorded="
                        Boolean(appointment.attendance)
                    "
                    session-outcome
                    fill
                />
            </div>
        </section>

        <section v-if="clinical" class="grid gap-3 border-t pt-5">
            <h2 class="text-lg font-semibold">Atención clínica</h2>
            <div class="grid auto-rows-[4.5rem] grid-cols-2 gap-2">
                <Sheet
                    v-for="section in clinical.sections"
                    :key="section.id"
                    :open="editingClinicalSection === section.id"
                    @update:open="
                        editingClinicalSection = $event ? section.id : null
                    "
                >
                    <SheetTrigger as-child>
                        <Button
                            type="button"
                            variant="outline"
                            class="h-full w-full flex-col gap-1 whitespace-normal"
                        >
                            <FileCheck2 aria-hidden="true" />
                            {{ section.title }}
                        </Button>
                    </SheetTrigger>
                    <PaymentSheetContent
                        :title="section.title"
                        :description="appointment.name"
                    >
                        <ClinicalSectionForm
                            :section="section"
                            :saved-fields="clinical.fields"
                            :intake-reason="clinical.intakeReason"
                            :save-url="
                                updateClinicalSection.url({
                                    appointment: appointment.id,
                                    section: section.id,
                                })
                            "
                            hide-heading
                            @saved="editingClinicalSection = null"
                        />
                    </PaymentSheetContent>
                </Sheet>
            </div>
        </section>
        <div
            v-if="nextSessionClientId || canReferClient"
            class="grid auto-rows-[4.5rem] grid-cols-2 gap-2"
        >
            <Button
                v-if="nextSessionClientId"
                as-child
                variant="outline"
                class="h-full w-full flex-col gap-1 whitespace-normal"
            >
                <Link
                    :href="
                        appointmentLink(nextSessionClientId, false, {
                            from: 'appointment',
                            previous_appointment_id: appointment.id,
                        })
                    "
                >
                    <CalendarPlus aria-hidden="true" /> Agendar próxima sesión
                </Link>
            </Button>
            <PatientReferralAction
                v-if="canReferClient"
                :url="referClient.url(appointment.id)"
                :options="referralOptions"
            />
        </div>

        <div
            v-if="canChangeAppointment || canCancelAppointment"
            class="grid auto-rows-[4.5rem] grid-cols-2 gap-2"
        >
            <p
                v-if="mode === 'applicant' && outsideChangeWindow"
                class="col-span-full text-sm text-muted-foreground"
            >
                El plazo de 24 horas terminó. Contacta a Amada Vida si necesitas
                cambiar tu cita.
            </p>
            <template v-else>
                <Button
                    v-if="canChangeAppointment"
                    variant="outline"
                    class="h-full w-full flex-col gap-1 whitespace-normal"
                    @click="openChange('reschedule')"
                    ><CalendarClock aria-hidden="true" /> Reprogramar
                    cita</Button
                >
                <Button
                    v-if="canCancelAppointment"
                    variant="outline"
                    class="h-full w-full flex-col gap-1 whitespace-normal"
                    @click="openChange('cancel')"
                    ><CalendarX aria-hidden="true" /> Cancelar cita</Button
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
            :payment-pending="Boolean(appointment.held_until)"
            :outstanding-balance="appointment.has_outstanding_balance"
            :allow-same-day="mode === 'assistant'"
        />
        <section
            v-if="
                (mode !== 'professional' &&
                    !paymentConfirmation &&
                    (canPayAppointment(appointment) ||
                        appointment.transfer ||
                        paypal.status)) ||
                appointment.interview_price === '0.00'
            "
            aria-label="Gestión del pago"
            class="grid gap-3"
        >
            <p v-if="appointment.has_outstanding_balance" class="text-sm">
                La sesión se realizó y el pago sigue pendiente.
            </p>
            <p
                v-if="appointment.status === 'payment_pending' && paypal.amount"
                class="text-sm font-medium"
            >
                {{
                    appointment.has_outstanding_balance
                        ? 'Saldo pendiente'
                        : 'Valor a pagar'
                }}
                · USD {{ paypal.amount }}
            </p>
            <p v-if="appointment.interview_price" class="text-sm">
                {{
                    appointment.interview_price === '0.00'
                        ? 'Entrevista sin costo'
                        : `Tarifa de la entrevista · USD ${appointment.interview_price}`
                }}
            </p>
            <Alert
                v-if="appointment.status === 'expired' && appointment.transfer"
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
                    >PayPal confirmó el cobro. Amada Vida debe revisar el pago
                    antes de asignar una cita.</AlertDescription
                >
            </Alert>
            <Alert v-else-if="awaitingPayPal">
                <Info aria-hidden="true" />
                <AlertTitle>Pago de PayPal en proceso</AlertTitle>
                <AlertDescription
                    >La cita se confirmará cuando PayPal complete el pago y el
                    apartado siga vigente.</AlertDescription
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
            <Button
                v-if="paypal.enabled && awaitingPayPal"
                type="button"
                variant="outline"
                class="min-h-18 w-full flex-col gap-1 whitespace-normal"
                :disabled="paypalForm.processing"
                @click="checkPayPal"
            >
                <FileSearch aria-hidden="true" /> Consultar pago de PayPal
            </Button>
            <InputError :message="paypalForm.errors.paypal" />
            <p
                v-if="appointment.status === 'held' && appointment.held_until"
                class="flex items-center gap-2 text-sm text-muted-foreground"
            >
                <Clock3 class="size-4 shrink-0" aria-hidden="true" />
                El apartado vence el
                {{ describeCompactMoment(appointment.held_until) }}.
            </p>
            <div
                v-if="
                    mode !== 'professional' &&
                    canPayAppointment(appointment) &&
                    !awaitingPayPal &&
                    !paypalNeedsReview &&
                    (!appointment.transfer || mode === 'assistant')
                "
                class="grid auto-rows-[4.5rem] grid-cols-2 gap-2"
            >
                <AppointmentPaymentSheet
                    v-if="!appointment.transfer"
                    v-model:open="transferOpen"
                    :appointment-id="appointment.id"
                    :can-confirm="mode === 'assistant'"
                    :from="backLabel === 'Pagos' ? 'payments' : undefined"
                >
                    <SheetTrigger as-child>
                        <Button
                            type="button"
                            variant="outline"
                            class="min-h-18 w-full flex-col gap-1 whitespace-normal"
                        >
                            <Receipt aria-hidden="true" /> Registrar
                            transferencia
                        </Button>
                    </SheetTrigger>
                </AppointmentPaymentSheet>
                <Button
                    v-if="
                        paypal.enabled &&
                        (appointment.status === 'held' ||
                            appointment.can_pay_session) &&
                        paypal.status !== 'denied'
                    "
                    type="button"
                    variant="outline"
                    class="min-h-18 w-full flex-col gap-1 whitespace-normal"
                    :disabled="paypalForm.processing"
                    @click="startPayPal"
                >
                    <CreditCard aria-hidden="true" /> Pagar USD
                    {{ paypal.amount }} con PayPal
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
                            class="min-h-18 w-full flex-col gap-1 whitespace-normal"
                        >
                            <CircleCheck aria-hidden="true" /> Confirmar pago
                        </Button>
                    </SheetTrigger>
                </AppointmentPaymentSheet>
            </div>
        </section>

        <section
            class="grid gap-3 border-t pt-5"
            aria-labelledby="appointment-timeline"
        >
            <h2 id="appointment-timeline" class="text-lg font-semibold">
                Cronología de la cita
            </h2>
            <AccordionRoot
                v-model="expandedEvent"
                type="single"
                collapsible
                class="divide-y border-y"
            >
                <AccordionItem
                    v-for="event in timeline"
                    :key="event.id"
                    :value="event.id"
                >
                    <AccordionHeader>
                        <component
                            :is="
                                event.change || event.payment || event.text
                                    ? AccordionTrigger
                                    : 'div'
                            "
                            class="group flex w-full items-start gap-3 py-4 text-left"
                        >
                            <span
                                class="grid size-8 shrink-0 place-items-center rounded-full bg-accent text-primary"
                            >
                                <component
                                    :is="event.icon"
                                    class="size-4"
                                    aria-hidden="true"
                                />
                            </span>
                            <span class="grid min-w-0 flex-1 gap-1">
                                <strong class="text-sm">{{
                                    event.title
                                }}</strong>
                                <time
                                    :datetime="event.date"
                                    class="grid gap-0.5 text-xs text-muted-foreground"
                                >
                                    <span>{{
                                        describeConsentTimestamp(event.date).day
                                    }}</span>
                                    <span
                                        >{{
                                            describeConsentTimestamp(event.date)
                                                .time
                                        }}<template v-if="event.change?.actor">
                                            · {{ event.change.actor }}</template
                                        ><template
                                            v-else-if="
                                                event.id === 'created' &&
                                                creationActorName
                                            "
                                        >
                                            · {{ creationActorName }}
                                        </template></span
                                    >
                                </time>
                            </span>
                            <ChevronDown
                                v-if="
                                    event.change || event.payment || event.text
                                "
                                class="mt-1 size-4 shrink-0 text-muted-foreground group-data-[state=open]:rotate-180"
                                aria-hidden="true"
                            />
                        </component>
                    </AccordionHeader>
                    <AccordionContent
                        v-if="event.change || event.payment || event.text"
                        class="grid gap-3 pb-4 pl-11 text-sm"
                    >
                        <template v-if="event.text">
                            <p>{{ event.text }}</p>
                            <p v-if="event.id === 'created' && creationActor">
                                {{
                                    creationActor === 'applicant'
                                        ? 'Solicitó'
                                        : 'Registró'
                                }}
                                {{
                                    creationActorName ||
                                    accountRoles[creationActor]
                                }}
                                <span
                                    v-if="creationActorName"
                                    class="text-muted-foreground"
                                    >· {{ accountRoles[creationActor] }}</span
                                >
                            </p>
                        </template>
                        <template v-if="event.payment">
                            <p v-if="event.payment.method">
                                {{
                                    event.payment.method === 'paypal'
                                        ? 'PayPal'
                                        : 'Transferencia bancaria'
                                }}
                            </p>
                            <p v-if="event.id === 'payment-registered'">
                                Registrado por
                                {{
                                    event.payment.actor
                                        ? accountRoles[event.payment.actor]
                                        : 'una cuenta sin identificar'
                                }}
                            </p>
                            <p v-else-if="event.payment.actor">
                                Confirmado por
                                {{ accountRoles[event.payment.actor] }}
                            </p>
                            <p v-else-if="event.payment.method === 'paypal'">
                                Confirmación automática de PayPal
                            </p>
                            <p
                                v-if="
                                    event.payment.method === 'paypal' &&
                                    paypal.amount
                                "
                            >
                                USD {{ paypal.amount }}
                            </p>
                            <p
                                v-if="
                                    event.id === 'payment-confirmed' &&
                                    !appointment.transfer &&
                                    appointment.payment_reference
                                "
                            >
                                Número de voucher ·
                                {{ appointment.payment_reference }}
                            </p>
                        </template>
                        <div
                            v-if="
                                appointment.transfer &&
                                (event.id === 'payment-confirmed' ||
                                    (!paymentConfirmation &&
                                        event.id === 'payment-registered'))
                            "
                            class="grid gap-3"
                        >
                            <dl class="grid gap-2 text-sm">
                                <div>
                                    <dt class="text-muted-foreground">
                                        Banco o medio de pago
                                    </dt>
                                    <dd class="wrap-anywhere">
                                        {{ appointment.transfer.bank }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-muted-foreground">
                                        Fecha de pago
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
                                        {{
                                            appointment.transfer.bank ===
                                            'PayPal'
                                                ? 'ID de transacción'
                                                : 'Número de voucher'
                                        }}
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
                                class="min-h-18 w-full flex-col gap-1 whitespace-normal sm:w-1/2"
                                @click="receiptOpen = true"
                            >
                                <FileSearch aria-hidden="true" /> Ver
                                comprobante
                            </Button>
                            <AppointmentReceiptSheet
                                v-if="receiptOpen"
                                v-model:open="receiptOpen"
                                :appointment-id="appointment.id"
                                :is-pdf="appointment.transfer.is_pdf"
                            />
                        </div>
                        <template v-if="event.change">
                            <p>
                                {{
                                    event.change.actor ??
                                    'Cuenta sin identificar'
                                }}<span
                                    v-if="event.change.role"
                                    class="text-muted-foreground"
                                >
                                    ·
                                    {{ accountRoles[event.change.role] }}</span
                                >
                            </p>
                            <dl class="grid grid-cols-2 gap-2">
                                <div>
                                    <dt class="text-muted-foreground">
                                        Horario anterior
                                    </dt>
                                    <dd>
                                        {{
                                            describeSchedule(
                                                event.change.previousStart,
                                                event.change.previousEnd,
                                            )
                                        }}
                                    </dd>
                                </div>
                                <div
                                    v-if="
                                        event.change.newStart &&
                                        event.change.newEnd
                                    "
                                >
                                    <dt class="text-muted-foreground">
                                        Nuevo horario
                                    </dt>
                                    <dd>
                                        {{
                                            describeSchedule(
                                                event.change.newStart,
                                                event.change.newEnd,
                                            )
                                        }}
                                    </dd>
                                </div>
                                <div class="col-span-2">
                                    <dt class="text-muted-foreground">
                                        Motivo
                                    </dt>
                                    <dd
                                        class="wrap-anywhere whitespace-pre-wrap"
                                    >
                                        {{
                                            event.change.reason ??
                                            'Sin motivo registrado'
                                        }}
                                    </dd>
                                </div>
                            </dl>
                        </template>
                    </AccordionContent>
                </AccordionItem>
            </AccordionRoot>
        </section>
        <InputError :message="confirmationError" />
        <ManagementConfirmation
            :action="action"
            @confirm="confirm"
            @cancel="cancel"
        />
    </section>
</template>
