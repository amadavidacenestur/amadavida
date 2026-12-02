<script setup lang="ts">
import { Check, Dot, Clock3 } from '@lucide/vue';
import StatusIcon from '@/components/StatusIcon.vue';
import { intakeStatus, type IntakeInterview } from '@/types/intake';

defineProps<{
    interview: IntakeInterview | null;
    inline?: boolean;
    iconOnly?: boolean;
}>();
</script>

<template>
    <StatusIcon
        :icon="
            interview?.status === 'confirmed' ? Check : interview ? Clock3 : Dot
        "
        :label="intakeStatus(interview)"
        :color="
            interview?.status === 'confirmed'
                ? 'text-emerald-700'
                : interview
                  ? 'text-amber-700'
                  : 'text-muted-foreground'
        "
        :inline="inline"
        :icon-only="iconOnly"
        show-label
    />
</template>
