<script setup lang="ts">
import { PopoverContent, PopoverPortal, type PopoverContentProps } from 'reka-ui';

const props = defineProps<PopoverContentProps>();
</script>

<template>
    <PopoverPortal>
        <PopoverContent v-bind="props" class="z-50 w-[min(17rem,calc(100vw-2rem))] rounded-md border bg-popover p-2 text-popover-foreground shadow-md">
            <slot />
        </PopoverContent>
    </PopoverPortal>
</template>
