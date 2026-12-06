<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{
    href?: string | null;
    title: string;
    status?: string;
    statusClass?: string;
    compactStatus?: string;
    subtitle?: string;
    metadata?: string;
    trailing?: string;
}>();
</script>

<template>
    <li class="min-w-0">
        <component
            :is="href ? Link : 'div'"
            v-bind="href ? { href } : {}"
            class="grid min-h-12 grid-cols-[auto_minmax(0,1fr)] items-start gap-2 rounded-lg border bg-background px-2.5 py-2 text-left text-sm transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            :class="{
                'hover:bg-accent/50': href,
                'grid-cols-[auto_minmax(0,1fr)_auto]': $slots.actions,
            }"
        >
            <slot name="icon" />
            <div class="grid min-w-0 gap-0.5">
                <div
                    class="grid grid-cols-[minmax(0,1fr)_minmax(0,auto)] items-center gap-2"
                >
                    <span
                        class="truncate leading-5 font-semibold"
                        :title="title"
                        >{{ title }}</span
                    >
                    <span
                        v-if="status"
                        class="max-w-28 truncate rounded-full border px-1.5 text-xs leading-4"
                        :class="statusClass"
                        :title="status"
                    >
                        <span v-if="compactStatus" class="sr-only">{{
                            status
                        }}</span>
                        <span :aria-hidden="compactStatus ? true : undefined">{{
                            compactStatus ?? status
                        }}</span>
                    </span>
                </div>
                <span
                    v-if="subtitle"
                    class="truncate text-xs leading-4 text-muted-foreground"
                    :title="subtitle"
                    >{{ subtitle }}</span
                >
                <div
                    v-if="metadata"
                    class="grid grid-cols-[minmax(0,1fr)_minmax(0,auto)] gap-2 text-xs leading-4 text-muted-foreground"
                >
                    <span class="truncate" :title="metadata">{{
                        metadata
                    }}</span>
                    <span
                        v-if="trailing"
                        class="truncate text-right tabular-nums"
                        :title="trailing"
                        >{{ trailing }}</span
                    >
                </div>
            </div>
            <slot name="actions" />
        </component>
    </li>
</template>
