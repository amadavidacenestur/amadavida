<script setup lang="ts">
import type { LucideIcon } from '@lucide/vue';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';

defineProps<{
    icon: LucideIcon;
    label: string;
    color: string;
    showLabel?: boolean;
}>();
</script>

<template>
    <span v-if="showLabel" :class="['inline-flex items-center gap-2', color]">
        <component :is="icon" class="size-5 shrink-0" aria-hidden="true" />
        <span>{{ label }}</span>
    </span>
    <Tooltip v-else>
        <TooltipTrigger as-child>
            <span
                :class="[
                    'inline-grid size-8 place-items-center rounded-md focus-visible:ring-2 focus-visible:ring-ring',
                    color,
                ]"
                role="img"
                :aria-label="label"
                tabindex="0"
            >
                <component :is="icon" class="size-5" aria-hidden="true" />
            </span>
        </TooltipTrigger>
        <TooltipContent>{{ label }}</TooltipContent>
    </Tooltip>
</template>
