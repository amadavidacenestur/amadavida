<script setup lang="ts">
import { Check, Dot, X, Clock3 } from '@lucide/vue';
import { computed } from 'vue';
import StatusIcon from '@/components/StatusIcon.vue';
import {
    appointmentStatusLabel,
    isPaymentPending,
    professionalAppointmentStatus,
} from '@/types/appointments';

const props = defineProps<{
    status: string;
    showLabel?: boolean;
    inline?: boolean;
    iconOnly?: boolean;
    operational?: boolean;
    hasTransfer?: boolean;
}>();
const label = computed(() =>
    props.operational
        ? professionalAppointmentStatus(props.status)
        : appointmentStatusLabel(props.status, props.hasTransfer),
);
const appearance = computed(() => {
    if (isPaymentPending(props.status)) {
        return { icon: Clock3, color: 'text-amber-700' };
    }
    if (props.status === 'confirmed') {
        return { icon: Check, color: 'text-emerald-700' };
    }
    if (props.status === 'expired' || props.status === 'cancelled') {
        return { icon: X, color: 'text-destructive' };
    }
    return { icon: Dot, color: 'text-muted-foreground' };
});
</script>

<template>
    <StatusIcon
        :icon="appearance.icon"
        :label="label"
        :color="appearance.color"
        :show-label="showLabel"
        :inline="inline"
        :icon-only="iconOnly"
    />
</template>
