<script setup lang="ts">
import { TabsTrigger, type TabsTriggerProps } from 'reka-ui';

defineProps<TabsTriggerProps>();
</script>

<template>
    <TabsTrigger :value="value" :disabled="disabled" class="inline-flex min-h-9 shrink-0 items-center justify-center rounded-md px-3 text-sm font-medium outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:pointer-events-none disabled:opacity-50 data-[state=active]:bg-background data-[state=active]:text-foreground data-[state=active]:shadow-sm">
        <slot />
    </TabsTrigger>
</template>
