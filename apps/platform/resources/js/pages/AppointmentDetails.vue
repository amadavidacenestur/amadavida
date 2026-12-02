<script setup lang="ts">
import { Head, setLayoutProps, useForm } from '@inertiajs/vue3';
import { CalendarDays, CircleAlert, Clock3, Info } from '@lucide/vue';
import { computed, onMounted, ref } from 'vue';
import AppointmentReceiptPreview from '@/components/AppointmentReceiptPreview.vue';
import AppointmentStatusIcon from '@/components/AppointmentStatusIcon.vue';
import AppointmentTransferFields from '@/components/AppointmentTransferFields.vue';
import InputError from '@/components/InputError.vue';
import PaymentSheetContent from '@/components/PaymentSheetContent.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { Sheet, SheetTrigger } from '@/components/ui/sheet';
import { describeDate, describeMoment } from '@/lib/localDate';
import {
    paypalCapture,
    paypalStart,
    previewReceipt,
    storeTransfer,
    showAppointment,
    showInternalAppointment,
    verifyPayment,
} from '@/routes/agenda';
import {
    describeSessionTime,
    isPaymentPending,
    type AppointmentEntry,
} from '@/types/appointments';

const props = defineProps<{
    appointment: AppointmentEntry & {
        reason: string | null;
        transfer: {
            bank: string;
            paid_on: string;
            voucher: string;
            is_pdf: boolean;
            has_receipt: boolean;
        } | null;
        payment_reference: string | null;
        payment_verified_at: string | null;
    };
    mode: 'applicant' | 'assistant' | 'professional';
    backLabel: string;
    backUrl: string;
    openPaymentForm: boolean;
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
const transferForm = useForm({
    bank: '',
    paid_on: '',
    voucher: '',
    receipt: null as File | null,
});

function registerTransfer(confirm = false) {
    transferForm
        .transform((data) => ({ ...data, confirm_payment: confirm }))
        .post(
            storeTransfer.url(props.appointment.id, {
                query: props.backLabel === 'Pagos' ? { from: 'payments' } : {},
            }),
            {
                preserveScroll: true,
                onSuccess: () => {
                    transferForm.reset();
                    transferOpen.value = false;
                },
            },
        );
}

const confirmationOpen = ref(false);
const verification = useForm<{ voucher?: string }>({});

function confirmPayment() {
    verification.patch(verifyPayment.url(props.appointment.id), {
        preserveScroll: true,
        onSuccess: () => {
            verification.reset();
            confirmationOpen.value = false;
        },
    });
}
</script>

<template>
    <section class="mx-auto grid w-full max-w-3xl gap-6 p-4 sm:p-6">
        <Head title="Detalle de cita" />
        <h1 class="sr-only">Detalle de cita</h1>
        <header class="grid gap-4">
            <AppointmentStatusIcon
                :status="appointment.status"
                :has-transfer="appointment.has_transfer"
                show-label
            />
            <div class="grid gap-2">
                <h2
                    class="flex items-start gap-2 text-xl leading-tight font-semibold capitalize sm:text-2xl"
                >
                    <CalendarDays
                        class="mt-0.5 size-5 shrink-0 text-primary"
                        aria-hidden="true"
                    />
                    <time :datetime="appointment.starts_at">{{
                        describeDate(appointment.starts_at.slice(0, 10))
                    }}</time>
                </h2>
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
            <dl class="grid gap-3 border-t pt-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-muted-foreground">
                        {{ mode === 'applicant' ? 'Profesional' : 'Cliente' }}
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
            v-if="
                (mode !== 'professional' &&
                    isPaymentPending(appointment.status)) ||
                appointment.payment_verified_at ||
                appointment.transfer ||
                paypal.status
            "
            aria-labelledby="payment-heading"
            class="grid gap-4 border-t pt-5"
        >
            <h2 id="payment-heading" class="text-lg font-semibold">Pago</h2>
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
                v-if="appointment.status === 'held' && appointment.held_until"
                class="flex items-center gap-2 text-sm text-muted-foreground"
            >
                <Clock3 class="size-4 shrink-0" aria-hidden="true" />
                El apartado vence el
                {{ describeMoment(appointment.held_until) }}.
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
                            {{ describeDate(appointment.transfer.paid_on) }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Número de voucher</dt>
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
                <Collapsible
                    v-if="
                        appointment.transfer.has_receipt &&
                        (mode !== 'assistant' ||
                            !isPaymentPending(appointment.status))
                    "
                    class="grid gap-3"
                >
                    <CollapsibleTrigger as-child>
                        <Button
                            type="button"
                            variant="outline"
                            class="min-h-11 w-full sm:w-fit"
                        >
                            Ver comprobante
                        </Button>
                    </CollapsibleTrigger>
                    <CollapsibleContent>
                        <AppointmentReceiptPreview
                            :url="previewReceipt.url(appointment.id)"
                            :is-pdf="appointment.transfer.is_pdf"
                        />
                    </CollapsibleContent>
                </Collapsible>
            </div>
            <dl
                v-if="appointment.payment_verified_at"
                class="grid gap-3 text-sm"
            >
                <div>
                    <dt class="text-muted-foreground">Pago confirmado el</dt>
                    <dd>
                        {{ describeMoment(appointment.payment_verified_at) }}
                    </dd>
                </div>
                <div
                    v-if="
                        appointment.payment_reference && !appointment.transfer
                    "
                >
                    <dt class="text-muted-foreground">Número de voucher</dt>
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
                <Sheet v-if="!appointment.transfer" v-model:open="transferOpen">
                    <SheetTrigger as-child>
                        <Button
                            type="button"
                            variant="outline"
                            class="min-h-11 w-full md:w-fit"
                        >
                            Registrar transferencia bancaria
                        </Button>
                    </SheetTrigger>
                    <PaymentSheetContent
                        title="Registrar transferencia bancaria"
                        description="Ingresa los datos de la transferencia y adjunta el comprobante."
                    >
                        <form
                            novalidate
                            class="grid gap-3"
                            @submit.prevent="registerTransfer()"
                        >
                            <AppointmentTransferFields
                                v-model:bank="transferForm.bank"
                                v-model:paid-on="transferForm.paid_on"
                                v-model:voucher="transferForm.voucher"
                                v-model:receipt="transferForm.receipt"
                                :errors="transferForm.errors"
                            />
                            <div class="grid gap-2 md:flex">
                                <Button
                                    type="submit"
                                    class="min-h-11"
                                    :disabled="transferForm.processing"
                                >
                                    Guardar comprobante
                                </Button>
                                <Button
                                    v-if="mode === 'assistant'"
                                    type="button"
                                    variant="outline"
                                    class="min-h-11"
                                    :disabled="transferForm.processing"
                                    @click="registerTransfer(true)"
                                >
                                    Guardar y confirmar pago
                                </Button>
                            </div>
                        </form>
                    </PaymentSheetContent>
                </Sheet>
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
                <Sheet
                    v-if="mode === 'assistant'"
                    v-model:open="confirmationOpen"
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
                    <PaymentSheetContent
                        title="Confirmar pago"
                        description="La cita quedará agendada al confirmar."
                    >
                        <form
                            novalidate
                            class="grid gap-3"
                            @submit.prevent="confirmPayment"
                        >
                            <Alert>
                                <Info aria-hidden="true" />
                                <AlertDescription
                                    >Confirma la cita solo si el pago fue
                                    recibido.</AlertDescription
                                >
                            </Alert>
                            <AppointmentReceiptPreview
                                v-if="appointment.transfer?.has_receipt"
                                :url="previewReceipt.url(appointment.id)"
                                :is-pdf="appointment.transfer.is_pdf"
                            />
                            <InputError
                                :message="verification.errors.voucher"
                            />
                            <Button
                                type="submit"
                                class="min-h-11 w-full sm:w-fit"
                                :disabled="verification.processing"
                                >Confirmar pago</Button
                            >
                        </form>
                    </PaymentSheetContent>
                </Sheet>
            </div>
        </section>
        <section
            aria-labelledby="reason-heading"
            class="grid gap-2 border-t pt-5"
        >
            <h2 id="reason-heading" class="text-lg font-semibold">
                Motivo de la sesión
            </h2>
            <p
                class="text-sm leading-relaxed wrap-anywhere whitespace-pre-wrap"
            >
                {{ appointment.reason || 'Sin motivo registrado' }}
            </p>
        </section>
    </section>
</template>
