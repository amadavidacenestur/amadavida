<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{ href?: string; title: string; subtitle?: string }>();
</script>

<template>
    <component
        :is="href ? Link : 'div'"
        v-bind="href ? { href } : {}"
        class="grid gap-2 rounded-lg border bg-background p-3 text-sm"
        :class="{ 'transition-colors hover:bg-accent/50 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none': href }"
    >
        <div class="flex items-start justify-between gap-2">
            <div class="grid min-w-0 gap-0.5">
                <h2 class="text-base font-semibold">{{ title }}</h2>
                <p v-if="subtitle" class="font-medium text-primary">{{ subtitle }}</p>
            </div>
            <slot name="indicator" />
        </div>
        <slot />
    </component>
</template>
