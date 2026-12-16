<script setup lang="ts">
import { CircleCheck, CreditCard, FileSearch, Receipt, X } from '@lucide/vue';
import { router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppointmentReceiptPreview from '@/components/AppointmentReceiptPreview.vue';
import DateFilterPicker from '@/components/DateFilterPicker.vue';
import PaymentBankField from '@/components/PaymentBankField.vue';
import InputError from '@/components/InputError.vue';
import PaymentSheetContent from '@/components/PaymentSheetContent.vue';
import ManagementConfirmation from '@/components/ManagementConfirmation.vue';
import { useManagementConfirmation } from '@/composables/useManagementConfirmation';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Sheet, SheetTrigger } from '@/components/ui/sheet';
import { todayInQuito } from '@/lib/localDate';
import {
    confirm,
    paypal,
    paypalCancel,
    receipt,
    store,
} from '@/routes/carePackages/payments';
import type { CarePackageBalance } from '@/types/appointments';

const props = defineProps<{
    carePackage: CarePackageBalance;
    internal?: boolean;
}>();
const actionClass = 'h-full w-full flex-col gap-1 whitespace-normal';
const actionGrid = 'grid auto-rows-[4.5rem] grid-cols-2 gap-2';
const open = ref(false);
const form = useForm({
    amount: '',
    bank: '',
    paid_on: todayInQuito(),
    voucher: '',
    receipt: null as File | null,
});
const confirmation = useManagementConfirmation();

const paypalForm = useForm<{ amount: string; paypal?: string }>({ amount: '' });
const pendingPayPal = computed(() =>
    props.carePackage.payments.find(
        (payment) => payment.method === 'paypal' && !payment.confirmed,
    ),
);
const paypalOpen = ref(false);

function updatePayPalAmount(event: Event) {
    const input = event.target;
    if (!(input instanceof HTMLInputElement)) return;

    if (/^[0-9]{0,7}(?:[.,][0-9]{0,2})?$/.test(input.value)) {
        paypalForm.amount = input.value;
    } else {
        input.value = paypalForm.amount;
    }
}

function pay(amount: string) {
    paypalForm.amount = amount.replace(',', '.');
    paypalForm.post(paypal.url(props.carePackage.id), { preserveScroll: true });
}

function cancelPayPal(payment: CarePackageBalance['payments'][number]) {
    void confirmation.review({
        title: 'Cancelar abono de PayPal',
        description: 'Se liberará el importe reservado para este abono.',
        confirmLabel: 'Cancelar abono',
        apply: () =>
            router.patch(
                paypalCancel.url(payment.id),
                {},
                { preserveScroll: true },
            ),
    });
}

function save() {
    form.transform((values) => ({
        ...values,
        amount: values.amount.replace(',', '.'),
    })).post(store.url(props.carePackage.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.resetAndClearErrors();
            open.value = false;
        },
    });
}

function review(payment: CarePackageBalance['payments'][number]) {
    void confirmation.review({
        title: 'Confirmar abono',
        description:
            payment.bank === 'PayPal'
                ? 'Confirma el abono después de verificar la transacción en PayPal.'
                : 'Confirma el abono después de revisar el comprobante.',
        details: [
            { label: 'Importe', value: `USD ${payment.amount}` },
            {
                label:
                    payment.bank === 'PayPal' ? 'ID de transacción' : 'Voucher',
                value: payment.voucher ?? '',
            },
        ],
        confirmLabel: 'Confirmar abono',
        apply: () =>
            router.patch(
                confirm.url({
                    carePackage: props.carePackage.id,
                    payment: payment.id,
                }),
                {},
                { preserveScroll: true },
            ),
    });
}
</script>

<template>
    <article class="grid gap-3 border-b pb-4 text-sm">
        <h3 class="font-semibold">
            Paquete de {{ carePackage.sessions }} sesiones
        </h3>
        <p class="text-muted-foreground">
            {{ carePackage.sessions - carePackage.reservedSessions }} sesiones
            disponibles
        </p>
        <p class="text-muted-foreground">
            {{ carePackage.completedSessions }} de
            {{ carePackage.sessions }} realizadas
        </p>
        <p v-if="carePackage.discountConfirmed === false">
            Tarifa individual · USD {{ carePackage.individualRate }} por sesión
            realizada.
        </p>
        <p v-else-if="carePackage.discountConfirmed === null">
            Para conservar el descuento, debe estar confirmado al menos el 50 %
            al registrar la primera sesión realizada.
        </p>
        <dl class="grid grid-cols-2 gap-2 tabular-nums sm:grid-cols-4">
            <div>
                <dt class="text-muted-foreground">Precio del paquete</dt>
                <dd>USD {{ carePackage.price }}</dd>
            </div>
            <div>
                <dt class="text-muted-foreground">Abonado</dt>
                <dd>USD {{ carePackage.paid }}</dd>
            </div>
            <div>
                <dt class="text-muted-foreground">Sesiones realizadas</dt>
                <dd>USD {{ carePackage.earned }}</dd>
            </div>
            <div>
                <dt class="text-muted-foreground">Saldo pendiente</dt>
                <dd>USD {{ carePackage.remaining }}</dd>
            </div>
        </dl>
        <p v-if="Number(carePackage.credit) > 0">
            Saldo a favor · USD {{ carePackage.credit }}
        </p>
        <ul v-if="carePackage.payments.length" class="divide-y">
            <li
                v-for="payment in carePackage.payments"
                :key="payment.id"
                class="grid gap-2 py-3"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <strong>USD {{ payment.amount }}</strong>
                    <Badge variant="outline">{{
                        payment.confirmed ? 'Confirmado' : 'En revisión'
                    }}</Badge>
                </div>
                <p class="text-muted-foreground">
                    {{
                        payment.method === 'paypal'
                            ? 'PayPal'
                            : `${payment.bank} · ${payment.voucher}`
                    }}
                </p>
                <div :class="actionGrid">
                    <Sheet
                        v-if="
                            payment.method === 'transfer' && payment.hasReceipt
                        "
                    >
                        <SheetTrigger as-child
                            ><Button variant="outline" :class="actionClass"
                                ><FileSearch aria-hidden="true" /> Ver
                                comprobante</Button
                            ></SheetTrigger
                        >
                        <PaymentSheetContent
                            title="Comprobante del abono"
                            description="Revisa el archivo adjunto a la transferencia."
                        >
                            <AppointmentReceiptPreview
                                :url="
                                    receipt.url({
                                        carePackage: carePackage.id,
                                        payment: payment.id,
                                    })
                                "
                                :is-pdf="payment.isPdf"
                            />
                        </PaymentSheetContent>
                    </Sheet>
                    <Button
                        v-if="
                            internal &&
                            payment.method === 'transfer' &&
                            !payment.confirmed
                        "
                        type="button"
                        :class="actionClass"
                        @click="review(payment)"
                        ><CircleCheck aria-hidden="true" /> Confirmar
                        abono</Button
                    >
                    <template
                        v-if="
                            !internal &&
                            payment.method === 'paypal' &&
                            !payment.confirmed
                        "
                    >
                        <Button
                            type="button"
                            variant="outline"
                            :disabled="paypalForm.processing"
                            :class="actionClass"
                            @click="pay(payment.amount)"
                            ><CreditCard aria-hidden="true" />
                            {{
                                payment.processing
                                    ? 'Consultar PayPal'
                                    : 'Retomar PayPal'
                            }}</Button
                        >
                        <Button
                            v-if="!payment.processing"
                            type="button"
                            variant="outline"
                            :class="actionClass"
                            @click="cancelPayPal(payment)"
                            ><X aria-hidden="true" /> Cancelar abono</Button
                        >
                    </template>
                </div>
            </li>
        </ul>
        <div v-if="Number(carePackage.available) > 0" :class="actionGrid">
            <Sheet v-if="Number(carePackage.available) > 0" v-model:open="open">
                <SheetTrigger as-child>
                    <Button :class="actionClass" variant="outline"
                        ><Receipt aria-hidden="true" /> Registrar abono</Button
                    >
                </SheetTrigger>
                <PaymentSheetContent
                    title="Registrar abono"
                    :description="`Disponible para abonar: USD ${carePackage.available}`"
                >
                    <form novalidate class="grid gap-3" @submit.prevent="save">
                        <div class="grid gap-2">
                            <Label :for="`package-amount-${carePackage.id}`"
                                >Importe (USD)</Label
                            >
                            <Input
                                :id="`package-amount-${carePackage.id}`"
                                v-model="form.amount"
                                inputmode="decimal"
                            />
                            <InputError :message="form.errors.amount" />
                        </div>
                        <PaymentBankField
                            :id="`package-bank-${carePackage.id}`"
                            v-model="form.bank"
                            :error="form.errors.bank"
                        />
                        <div class="grid gap-2">
                            <Label :for="`package-date-${carePackage.id}`"
                                >Fecha de pago</Label
                            >
                            <DateFilterPicker
                                v-model="form.paid_on"
                                label="Fecha de pago"
                                :trigger-id="`package-date-${carePackage.id}`"
                                trigger-class="md:w-full"
                                :show-label="false"
                                disable-future
                            />
                            <InputError :message="form.errors.paid_on" />
                        </div>
                        <div class="grid gap-2">
                            <Label :for="`package-voucher-${carePackage.id}`">{{
                                form.bank === 'PayPal'
                                    ? 'ID de transacción'
                                    : 'Número de voucher'
                            }}</Label>
                            <Input
                                :id="`package-voucher-${carePackage.id}`"
                                v-model="form.voucher"
                                :placeholder="
                                    form.bank === 'PayPal'
                                        ? 'ID del pago en PayPal'
                                        : '0123456789'
                                "
                            />
                            <InputError :message="form.errors.voucher" />
                        </div>
                        <div class="grid gap-2">
                            <Label :for="`package-receipt-${carePackage.id}`">{{
                                form.bank === 'PayPal'
                                    ? 'Comprobante (opcional)'
                                    : 'Comprobante'
                            }}</Label>
                            <Input
                                :id="`package-receipt-${carePackage.id}`"
                                type="file"
                                accept=".jpg,.jpeg,.webp,.png,.bmp,.pdf"
                                @change="
                                    form.receipt =
                                        ($event.target as HTMLInputElement)
                                            .files?.[0] ?? null
                                "
                            />
                            <InputError :message="form.errors.receipt" />
                        </div>
                        <Button
                            type="submit"
                            class="min-h-11 w-full"
                            :disabled="form.processing"
                            >Registrar abono</Button
                        >
                    </form>
                </PaymentSheetContent>
            </Sheet>
            <Sheet
                v-if="
                    !internal &&
                    carePackage.paypalEnabled &&
                    !pendingPayPal &&
                    Number(carePackage.available) > 0
                "
                v-model:open="paypalOpen"
            >
                <SheetTrigger as-child>
                    <Button
                        variant="outline"
                        :class="actionClass"
                        @click="paypalForm.amount = carePackage.available"
                        ><CreditCard aria-hidden="true" /> Pagar con
                        PayPal</Button
                    >
                </SheetTrigger>
                <PaymentSheetContent
                    title="Abonar con PayPal"
                    :description="`Disponible para abonar: USD ${carePackage.available}`"
                >
                    <form
                        novalidate
                        class="grid gap-3"
                        @submit.prevent="pay(paypalForm.amount)"
                    >
                        <Label :for="`paypal-package-${carePackage.id}`"
                            >Importe (USD)</Label
                        >
                        <input
                            :id="`paypal-package-${carePackage.id}`"
                            :value="paypalForm.amount"
                            type="text"
                            inputmode="decimal"
                            autocomplete="off"
                            class="h-9 w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-1 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm"
                            @input="updatePayPalAmount"
                        />
                        <InputError
                            :message="
                                paypalForm.errors.amount ||
                                paypalForm.errors.paypal
                            "
                        />
                        <Button
                            type="submit"
                            class="min-h-11 w-full"
                            :disabled="
                                paypalForm.processing ||
                                !(
                                    Number(
                                        paypalForm.amount.replace(',', '.'),
                                    ) > 0
                                )
                            "
                            >Continuar a PayPal</Button
                        >
                    </form>
                </PaymentSheetContent>
            </Sheet>
        </div>
        <InputError v-if="pendingPayPal" :message="paypalForm.errors.paypal" />
        <ManagementConfirmation
            :action="confirmation.action.value"
            @confirm="confirmation.confirm"
            @cancel="confirmation.cancel"
        />
    </article>
</template>
