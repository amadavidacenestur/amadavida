<script setup lang="ts">
import { Hash, Paperclip } from '@lucide/vue';
import { onMounted, ref, useId } from 'vue';
import DateFilterPicker from '@/components/DateFilterPicker.vue';
import PaymentBankField from '@/components/PaymentBankField.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { todayInQuito } from '@/lib/localDate';

defineProps<{
    errors: Partial<Record<'bank' | 'paid_on' | 'voucher' | 'receipt', string>>;
    optionalReceipt?: boolean;
}>();

const bank = defineModel<string>('bank', { required: true });
const paidOn = defineModel<string>('paidOn', { required: true });
const voucher = defineModel<string>('voucher', { required: true });
const receipt = defineModel<File | null>('receipt', { required: true });
const id = useId();
const receiptInput = ref<HTMLInputElement | null>(null);
const fieldClass =
    'h-11 w-full border-input bg-transparent text-base font-normal md:h-9 md:w-full md:text-sm';
const actionFieldClass = `${fieldClass} justify-start shadow-xs hover:bg-accent/30 [&_svg]:text-muted-foreground`;

onMounted(() => {
    if (!paidOn.value) paidOn.value = todayInQuito();
});

function selectReceipt(event: Event) {
    if (event.target instanceof HTMLInputElement) {
        receipt.value = event.target.files?.item(0) ?? null;
    }
}
</script>

<template>
    <div class="grid min-w-0 gap-3">
        <PaymentBankField
            :id="`${id}-bank`"
            v-model="bank"
            :error="errors.bank"
            :field-class="fieldClass"
        />
        <div class="grid gap-1.5">
            <Label :for="`${id}-paid-on`">Fecha de pago</Label>
            <DateFilterPicker
                v-model="paidOn"
                label="Fecha de pago"
                :trigger-id="`${id}-paid-on`"
                :show-label="false"
                :trigger-class="actionFieldClass"
                title="Fecha de pago"
                placeholder="Seleccionar"
                disable-future
            />
            <InputError :message="errors.paid_on" />
        </div>
        <div class="grid gap-1.5">
            <Label :for="`${id}-voucher`">{{
                bank === 'PayPal' ? 'ID de transacción' : 'Número de voucher'
            }}</Label>
            <div class="relative">
                <Hash
                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    aria-hidden="true"
                />
                <Input
                    :id="`${id}-voucher`"
                    v-model="voucher"
                    :placeholder="
                        bank === 'PayPal'
                            ? 'ID del pago en PayPal'
                            : '0123456789'
                    "
                    :class="[fieldClass, 'pl-9']"
                    maxlength="120"
                    required
                />
            </div>
            <InputError :message="errors.voucher" />
        </div>
        <div class="grid gap-1.5">
            <Label :for="`${id}-receipt`">
                {{
                    optionalReceipt || bank === 'PayPal'
                        ? 'Comprobante (opcional)'
                        : 'Comprobante'
                }}
            </Label>
            <input
                ref="receiptInput"
                type="file"
                hidden
                accept=".jpg,.jpeg,.webp,.png,.bmp,.pdf"
                @change="selectReceipt"
            />
            <Button
                :id="`${id}-receipt`"
                type="button"
                variant="outline"
                :class="actionFieldClass"
                :aria-describedby="`${id}-receipt-formats`"
                @click="receiptInput?.click()"
            >
                <Paperclip aria-hidden="true" />
                <span class="min-w-0 truncate" :title="receipt?.name">
                    {{ receipt?.name ?? 'Seleccionar archivo' }}
                </span>
            </Button>
            <p
                :id="`${id}-receipt-formats`"
                class="text-xs text-muted-foreground"
            >
                JPG, JPEG, WebP, PNG, BMP o PDF. Hasta 5 MB.
            </p>
            <InputError :message="errors.receipt" />
        </div>
    </div>
</template>
