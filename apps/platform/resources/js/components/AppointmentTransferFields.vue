<script setup lang="ts">
import { Hash, Landmark, Paperclip } from '@lucide/vue';
import { onMounted, ref, useId } from 'vue';
import DateFilterPicker from '@/components/DateFilterPicker.vue';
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
        <div class="grid gap-1.5">
            <Label :for="`${id}-bank`">Banco</Label>
            <div class="relative">
                <Landmark
                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    aria-hidden="true"
                />
                <Input
                    :id="`${id}-bank`"
                    v-model="bank"
                    placeholder="Banco Pichincha"
                    maxlength="120"
                    :class="[fieldClass, 'pl-9']"
                    required
                />
            </div>
            <InputError :message="errors.bank" />
        </div>
        <div class="grid gap-1.5">
            <Label :for="`${id}-paid-on`">Fecha de transferencia</Label>
            <DateFilterPicker
                v-model="paidOn"
                label="Fecha de transferencia"
                :trigger-id="`${id}-paid-on`"
                :show-label="false"
                :trigger-class="actionFieldClass"
                title="Fecha de transferencia"
                placeholder="Seleccionar"
                disable-future
            />
            <InputError :message="errors.paid_on" />
        </div>
        <div class="grid gap-1.5">
            <Label :for="`${id}-voucher`">Número de voucher</Label>
            <div class="relative">
                <Hash
                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    aria-hidden="true"
                />
                <Input
                    :id="`${id}-voucher`"
                    v-model="voucher"
                    placeholder="0123456789"
                    :class="[fieldClass, 'pl-9']"
                    maxlength="120"
                    required
                />
            </div>
            <InputError :message="errors.voucher" />
        </div>
        <div class="grid gap-1.5">
            <Label :for="`${id}-receipt`">
                {{ optionalReceipt ? 'Comprobante (opcional)' : 'Comprobante' }}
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
