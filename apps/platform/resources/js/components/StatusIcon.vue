<script setup lang="ts">
import type { LucideIcon } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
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
    <Badge
        v-if="showLabel"
        variant="outline"
        :class="['max-w-full gap-1.5 whitespace-normal', color]"
    >
        <component :is="icon" class="size-3.5 shrink-0" aria-hidden="true" />
        <span>{{ label }}</span>
    </Badge>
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
