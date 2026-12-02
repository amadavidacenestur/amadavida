<script setup lang="ts">
import { CircleCheck, CircleDot, CircleX, Clock3 } from '@lucide/vue';
import { computed } from 'vue';
import StatusIcon from '@/components/StatusIcon.vue';
import { appointmentStatus, isPaymentPending } from '@/types/appointments';

const props = defineProps<{
    status: string;
    showLabel?: boolean;
    hasTransfer?: boolean;
}>();
const label = computed(() =>
    props.hasTransfer && isPaymentPending(props.status)
        ? 'Comprobante en revisión'
        : appointmentStatus(props.status),
);
const appearance = computed(() => {
    if (isPaymentPending(props.status)) {
        return { icon: Clock3, color: 'text-amber-700' };
    }
    if (props.status === 'confirmed') {
        return { icon: CircleCheck, color: 'text-emerald-700' };
    }
    if (props.status === 'expired') {
        return { icon: CircleX, color: 'text-destructive' };
    }
    return { icon: CircleDot, color: 'text-muted-foreground' };
});
</script>

<template>
    <StatusIcon
        :icon="appearance.icon"
        :label="label"
        :color="appearance.color"
        :show-label="showLabel"
    />
</template>
