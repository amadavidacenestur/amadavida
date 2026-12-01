<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronRight, type LucideIcon } from '@lucide/vue';

defineProps<{
    href: string;
    title: string;
    icon: LucideIcon;
}>();
</script>

<template>
    <li class="min-w-0">
        <Link
            :href="href"
            class="grid min-h-20 grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-3 rounded-xl border bg-background p-3 text-left text-sm transition-colors hover:bg-accent/50 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        >
            <span
                class="grid size-10 place-items-center rounded-full bg-accent text-primary"
            >
                <component :is="icon" class="size-5" aria-hidden="true" />
            </span>
            <div class="grid min-w-0 gap-1">
                <span class="font-semibold wrap-anywhere">{{ title }}</span>
                <slot />
            </div>
            <ChevronRight
                class="size-4 text-muted-foreground"
                aria-hidden="true"
            />
        </Link>
    </li>
</template>
