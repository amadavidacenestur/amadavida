<script setup lang="ts">
import { TabsList, type TabsListProps } from 'reka-ui';

defineProps<TabsListProps>();
</script>

<template>
    <TabsList class="inline-flex w-fit max-w-full items-center gap-1 overflow-x-auto rounded-lg bg-muted p-1 text-muted-foreground">
        <slot />
    </TabsList>
</template>
