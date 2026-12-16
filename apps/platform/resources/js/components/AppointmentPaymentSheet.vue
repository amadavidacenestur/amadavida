<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Info } from '@lucide/vue';
import { ref, watch } from 'vue';
import AppointmentReceiptPreview from '@/components/AppointmentReceiptPreview.vue';
import AppointmentTransferFields from '@/components/AppointmentTransferFields.vue';
import InputError from '@/components/InputError.vue';
import PaymentSheetContent from '@/components/PaymentSheetContent.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Sheet } from '@/components/ui/sheet';
import { describeDate } from '@/lib/localDate';
import {
    previewReceipt,
    storeTransfer,
    transferDetails,
    verifyPayment,
} from '@/routes/agenda';

const props = defineProps<{
    appointmentId: number;
    canConfirm?: boolean;
    verifying?: boolean;
    receipt?: { has_receipt: boolean; is_pdf: boolean } | null;
    from?: 'payments' | 'intake-list' | 'intake-details' | 'appointment-list';
}>();

const open = defineModel<boolean>('open', { required: true });
const form = useForm({
    bank: '',
    paid_on: '',
    voucher: '',
    receipt: null as File | null,
});
const verification = useForm<{ voucher?: string }>({});

const transfer = ref<{ bank: string; paid_on: string; voucher: string } | null>(
    null,
);
const transferError = ref(false);

watch(
    () => [open.value, props.verifying, props.appointmentId] as const,
    async ([isOpen, verifying, id], _, onCleanup) => {
        transfer.value = null;
        transferError.value = false;
        if (!isOpen || !verifying) return;

        const controller = new AbortController();
        onCleanup(() => controller.abort());
        try {
            const response = await fetch(transferDetails.url(id), {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            if (!response.ok)
                throw new Error('Could not load transfer details');

            const details = await response.json();
            if (!controller.signal.aborted) transfer.value = details;
        } catch {
            if (!controller.signal.aborted) transferError.value = true;
        }
    },
    { immediate: true },
);

function submit(confirm = false) {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
            form.reset();
            verification.reset();
        },
    };
    const query = props.from ? { from: props.from } : {};

    if (props.verifying) {
        if (!transfer.value || verification.processing) return;
        verification.patch(
            verifyPayment.url(props.appointmentId, { query }),
            options,
        );
        return;
    }

    form.transform((data) => ({ ...data, confirm_payment: confirm })).post(
        storeTransfer.url(props.appointmentId, { query }),
        options,
    );
}
</script>

<template>
    <Sheet v-model:open="open">
        <slot />
        <PaymentSheetContent
            :title="verifying ? 'Confirmar pago' : 'Registrar pago'"
            :description="
                verifying
                    ? 'La cita quedará agendada al confirmar.'
                    : 'Ingresa los datos del pago para su verificación.'
            "
        >
            <form
                v-if="verifying"
                novalidate
                class="grid gap-3"
                @submit.prevent="submit()"
            >
                <Alert>
                    <Info aria-hidden="true" />
                    <AlertDescription
                        >Confirma la cita solo si el pago fue
                        recibido.</AlertDescription
                    >
                </Alert>
                <dl
                    v-if="transfer"
                    class="grid gap-3 rounded-md border p-3 text-sm sm:grid-cols-2"
                >
                    <div>
                        <dt class="text-muted-foreground">
                            Banco o medio de pago
                        </dt>
                        <dd class="font-medium wrap-anywhere">
                            {{ transfer.bank }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Fecha de pago</dt>
                        <dd class="font-medium">
                            {{ describeDate(transfer.paid_on) }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">
                            {{
                                transfer.bank === 'PayPal'
                                    ? 'ID de transacción'
                                    : 'Número de voucher'
                            }}
                        </dt>
                        <dd class="font-medium wrap-anywhere">
                            {{ transfer.voucher }}
                        </dd>
                    </div>
                </dl>
                <p
                    v-else-if="transferError"
                    role="alert"
                    class="text-sm text-destructive"
                >
                    No se pudieron cargar los datos del pago. Cierra el panel y
                    vuelve a intentarlo.
                </p>
                <p v-else role="status" class="text-sm text-muted-foreground">
                    Cargando datos del pago…
                </p>
                <AppointmentReceiptPreview
                    v-if="receipt?.has_receipt"
                    :url="previewReceipt.url(appointmentId)"
                    :is-pdf="receipt.is_pdf"
                />
                <InputError :message="verification.errors.voucher" />
                <Button
                    type="submit"
                    class="min-h-11 w-full sm:w-fit"
                    :disabled="verification.processing || !transfer"
                >
                    Confirmar pago
                </Button>
            </form>
            <form
                v-else
                novalidate
                class="grid gap-3"
                @submit.prevent="submit()"
            >
                <AppointmentTransferFields
                    v-model:bank="form.bank"
                    v-model:paid-on="form.paid_on"
                    v-model:voucher="form.voucher"
                    v-model:receipt="form.receipt"
                    :errors="form.errors"
                />
                <div class="grid gap-2 md:flex">
                    <Button
                        type="submit"
                        class="min-h-11"
                        :disabled="form.processing"
                    >
                        Guardar comprobante
                    </Button>
                    <Button
                        v-if="canConfirm"
                        type="button"
                        variant="outline"
                        class="min-h-11"
                        :disabled="form.processing"
                        @click="submit(true)"
                    >
                        Guardar y confirmar pago
                    </Button>
                </div>
            </form>
        </PaymentSheetContent>
    </Sheet>
</template>
