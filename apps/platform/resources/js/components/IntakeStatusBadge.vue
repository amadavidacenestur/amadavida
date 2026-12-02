<script setup lang="ts">
import { ArrowUpRight, Check, Dot, Clock3, X } from '@lucide/vue';
import { computed } from 'vue';
import StatusIcon from '@/components/StatusIcon.vue';
import { intakeStatus, type IntakeInterview } from '@/types/intake';

const props = defineProps<{
    interview: IntakeInterview | null;
    discarded?: boolean;
    inline?: boolean;
    iconOnly?: boolean;
}>();

const label = computed(() => intakeStatus(props.interview, props.discarded));
const appearance = {
    'Sin gestionar': { icon: Dot, color: 'text-muted-foreground' },
    'Pendiente de pago': { icon: Clock3, color: 'text-amber-700' },
    Agendado: { icon: Check, color: 'text-emerald-700' },
    Derivado: { icon: ArrowUpRight, color: 'text-primary' },
    Descartada: { icon: X, color: 'text-destructive' },
};
</script>

<template>
    <StatusIcon
        v-bind="appearance[label]"
        :label="label"
        :inline="inline"
        :icon-only="iconOnly"
        show-label
    />
</template>
