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
    inline?: boolean;
    iconOnly?: boolean;
}>();
</script>

<template>
    <span
        v-if="iconOnly"
        aria-hidden="true"
        :class="[
            'grid size-7 place-items-center rounded-full bg-[color-mix(in_srgb,currentColor_15%,transparent)]',
            color,
        ]"
    >
        <component :is="icon" class="size-3.5" aria-hidden="true" />
    </span>
    <span
        v-else-if="inline"
        class="flex w-fit max-w-full items-start gap-1.5 text-left leading-4 whitespace-normal text-foreground"
    >
        <span
            :class="[
                'grid size-4 shrink-0 place-items-center rounded-full bg-[color-mix(in_srgb,currentColor_15%,transparent)]',
                color,
            ]"
        >
            <component :is="icon" class="size-3" aria-hidden="true" />
        </span>
        <span>{{ label }}</span>
    </span>
    <Badge
        v-else-if="showLabel"
        variant="outline"
        :class="['max-w-full gap-1.5 whitespace-normal', color]"
    >
        <span
            class="grid size-3.5 shrink-0 place-items-center rounded-full bg-[color-mix(in_srgb,currentColor_15%,transparent)]"
        >
            <component :is="icon" class="size-2.5" aria-hidden="true" />
        </span>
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
                <span
                    class="grid size-5 place-items-center rounded-full bg-[color-mix(in_srgb,currentColor_15%,transparent)]"
                >
                    <component :is="icon" class="size-3.5" aria-hidden="true" />
                </span>
            </span>
        </TooltipTrigger>
        <TooltipContent>{{ label }}</TooltipContent>
    </Tooltip>
</template>
