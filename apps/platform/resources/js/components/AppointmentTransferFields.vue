<script setup lang="ts">
import { useId } from 'vue';
import DateFilterPicker from '@/components/DateFilterPicker.vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineProps<{
    errors: Partial<Record<'bank' | 'paid_on' | 'voucher' | 'receipt', string>>;
    optionalReceipt?: boolean;
}>();

const bank = defineModel<string>('bank', { required: true });
const paidOn = defineModel<string>('paidOn', { required: true });
const voucher = defineModel<string>('voucher', { required: true });
const receipt = defineModel<File | null>('receipt', { required: true });
const id = useId();

function selectReceipt(event: Event) {
    if (event.target instanceof HTMLInputElement) {
        receipt.value = event.target.files?.item(0) ?? null;
    }
}
</script>

<template>
    <div class="grid min-w-0 gap-3">
        <div class="grid gap-1.5">
            <Label :for="`${id}-bank`">Banco</Label>
            <Input
                :id="`${id}-bank`"
                v-model="bank"
                maxlength="120"
                class="h-11 md:h-9"
                required
            />
            <InputError :message="errors.bank" />
        </div>
        <div class="grid gap-1.5">
            <Label :for="`${id}-paid-on`">Fecha de transferencia</Label>
            <DateFilterPicker
                v-model="paidOn"
                label="Fecha de transferencia"
                :trigger-id="`${id}-paid-on`"
                :show-label="false"
                trigger-class="h-11 w-full border-input bg-transparent text-base font-normal md:h-9 md:w-full md:text-sm"
                title="Fecha de transferencia"
                placeholder="Seleccionar"
                disable-future
            />
            <InputError :message="errors.paid_on" />
        </div>
        <div class="grid gap-1.5">
            <Label :for="`${id}-voucher`">Número de voucher</Label>
            <Input
                :id="`${id}-voucher`"
                v-model="voucher"
                class="h-11 md:h-9"
                maxlength="120"
                required
            />
            <InputError :message="errors.voucher" />
        </div>
        <div class="grid gap-1.5">
            <Label :for="`${id}-receipt`">
                {{ optionalReceipt ? 'Comprobante (opcional)' : 'Comprobante' }}
            </Label>
            <Input
                :id="`${id}-receipt`"
                type="file"
                class="h-11 md:h-9"
                accept=".jpg,.jpeg,.webp,.png,.bmp,.pdf"
                :aria-describedby="`${id}-receipt-formats`"
                :required="!optionalReceipt"
                @change="selectReceipt"
            />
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
