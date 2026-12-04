<script setup lang="ts">
import { CalendarClock, CalendarX, FileSearch, Receipt } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { isPaymentPending } from '@/types/appointments';
import type { AppointmentEntry } from '@/types/appointments';

const props = defineProps<{
    appointment: AppointmentEntry;
    mode: 'assistant' | 'professional' | 'applicant';
}>();
const emit = defineEmits<{
    change: [operation: 'cancel' | 'reschedule'];
    receipt: [];
    payment: [];
}>();
const actions = computed(() => {
    const row = props.appointment;
    const available = !row.outsideChangeWindow || props.mode !== 'applicant';
    return [
        {
            visible: available && row.canChangeAppointment,
            label: 'Reprogramar cita',
            icon: CalendarClock,
            run: () => emit('change', 'reschedule'),
        },
        {
            visible: available && row.canCancelAppointment,
            label: 'Cancelar cita',
            icon: CalendarX,
            run: () => emit('change', 'cancel'),
        },
        {
            visible: props.mode !== 'professional' && row.has_receipt,
            label: 'Ver comprobante',
            icon: FileSearch,
            run: () => emit('receipt'),
        },
        {
            visible:
                props.mode !== 'professional' &&
                isPaymentPending(row.status) &&
                !row.paypal_in_progress &&
                (props.mode === 'assistant' || !row.has_transfer),
            label: row.has_transfer
                ? 'Confirmar pago'
                : 'Registrar transferencia',
            icon: Receipt,
            run: () => emit('payment'),
        },
    ].filter((item) => item.visible);
});
</script>

<template>
    <TooltipProvider v-if="actions.length">
        <div class="flex flex-wrap justify-end gap-1">
            <Tooltip v-for="item in actions" :key="item.label">
                <TooltipTrigger as-child>
                    <Button
                        type="button"
                        variant="outline"
                        size="icon"
                        :aria-label="`${item.label} · ${appointment.name}`"
                        @click.stop="item.run()"
                    >
                        <component :is="item.icon" aria-hidden="true" />
                    </Button>
                </TooltipTrigger>
                <TooltipContent>{{ item.label }}</TooltipContent>
            </Tooltip>
        </div>
    </TooltipProvider>
</template>
