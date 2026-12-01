<script setup lang="ts">
import { Head, setLayoutProps, useForm } from '@inertiajs/vue3';
import AppointmentStatusIcon from '@/components/AppointmentStatusIcon.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { describeMoment } from '@/lib/localDate';
import {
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
        payment_reference: string | null;
        payment_verified_at: string | null;
    };
    mode: 'applicant' | 'assistant' | 'professional';
    backLabel: string;
    backUrl: string;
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

const verification = useForm({ reference: '' });

function confirmPayment() {
    verification.patch(verifyPayment.url(props.appointment.id), {
        preserveScroll: true,
        onSuccess: () => verification.reset(),
    });
}
</script>

<template>
    <section class="mx-auto grid w-full max-w-3xl gap-6 p-4 sm:p-6">
        <Head title="Detalle de cita" />
        <h1 class="sr-only">Detalle de cita</h1>
        <dl class="grid gap-4 text-sm">
            <div>
                <dt class="text-muted-foreground">
                    {{ mode === 'applicant' ? 'Profesional' : 'Cliente' }}
                </dt>
                <dd class="text-lg font-semibold wrap-anywhere">
                    {{ appointment.name }}
                </dd>
            </div>
            <div v-if="appointment.professional_name">
                <dt class="text-muted-foreground">Profesional</dt>
                <dd class="wrap-anywhere">
                    {{ appointment.professional_name }}
                </dd>
            </div>
            <div>
                <dt class="text-muted-foreground">Fecha y hora</dt>
                <dd>
                    <time :datetime="appointment.starts_at">{{
                        describeMoment(appointment.starts_at)
                    }}</time>
                    <p class="text-muted-foreground">
                        {{
                            describeSessionTime(
                                appointment.starts_at,
                                appointment.ends_at,
                            )
                        }}
                    </p>
                </dd>
            </div>
            <div>
                <dt class="mb-1 text-muted-foreground">Estado</dt>
                <dd>
                    <AppointmentStatusIcon
                        :status="appointment.status"
                        show-label
                    />
                </dd>
            </div>
            <div>
                <dt class="text-muted-foreground">Motivo de la sesión</dt>
                <dd class="wrap-anywhere whitespace-pre-wrap">
                    {{ appointment.reason || 'Sin motivo registrado' }}
                </dd>
            </div>
        </dl>

        <section
            v-if="
                isPaymentPending(appointment.status) ||
                appointment.payment_verified_at
            "
            class="grid gap-3 border-t pt-5"
        >
            <h2 class="font-semibold">Pago</h2>
            <p
                v-if="appointment.status === 'held' && appointment.held_until"
                class="text-sm"
            >
                El apartado vence el
                {{ describeMoment(appointment.held_until) }}.
            </p>
            <dl
                v-if="appointment.payment_verified_at"
                class="grid gap-3 text-sm"
            >
                <div>
                    <dt class="text-muted-foreground">Verificado</dt>
                    <dd>
                        {{ describeMoment(appointment.payment_verified_at) }}
                    </dd>
                </div>
                <div v-if="appointment.payment_reference">
                    <dt class="text-muted-foreground">Referencia</dt>
                    <dd class="wrap-anywhere">
                        {{ appointment.payment_reference }}
                    </dd>
                </div>
            </dl>
            <form
                v-else-if="mode === 'assistant'"
                novalidate
                class="grid gap-3"
                @submit.prevent="confirmPayment"
            >
                <p class="text-sm text-muted-foreground">
                    Verifica el pago antes de confirmar la cita.
                </p>
                <Label for="payment-reference"
                    >Referencia del pago (obligatoria)</Label
                >
                <Input
                    id="payment-reference"
                    v-model="verification.reference"
                    maxlength="120"
                    required
                />
                <InputError :message="verification.errors.reference" />
                <Button
                    type="submit"
                    class="min-h-11 w-full sm:w-fit"
                    :disabled="verification.processing"
                    >Verificar pago</Button
                >
            </form>
            <p v-else class="text-sm text-muted-foreground">
                {{
                    mode === 'applicant'
                        ? 'Tu cita está pendiente de pago. El registro de comprobantes todavía no está disponible.'
                        : 'La cita está pendiente de verificación del pago.'
                }}
            </p>
        </section>
    </section>
</template>
