<script setup lang="ts">
import AppointmentReceiptPreview from '@/components/AppointmentReceiptPreview.vue';
import PaymentSheetContent from '@/components/PaymentSheetContent.vue';
import { Sheet } from '@/components/ui/sheet';
import { previewReceipt } from '@/routes/agenda';

defineProps<{ appointmentId: number; isPdf: boolean }>();
const open = defineModel<boolean>('open', { required: true });
</script>

<template>
    <Sheet v-model:open="open">
        <PaymentSheetContent
            title="Comprobante de pago"
            description="Vista previa del archivo adjunto a la cita."
        >
            <AppointmentReceiptPreview
                :url="previewReceipt.url(appointmentId)"
                :is-pdf="isPdf"
            />
        </PaymentSheetContent>
    </Sheet>
</template>
