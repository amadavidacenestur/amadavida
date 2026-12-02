<script setup lang="ts">
import { useMobileViewport } from '@/composables/useMobileViewport';
import {
    SheetContent,
    SheetDescription,
    SheetTitle,
} from '@/components/ui/sheet';

defineProps<{ title: string; description: string }>();

const isMobile = useMobileViewport();
</script>

<template>
    <SheetContent
        :side="isMobile ? 'bottom' : 'right'"
        class="overflow-y-auto p-4 md:w-full md:max-w-lg md:p-6"
        :class="
            isMobile
                ? 'max-h-[85dvh] rounded-t-xl pb-[max(1rem,env(safe-area-inset-bottom))]'
                : ''
        "
    >
        <div class="grid gap-1 pr-6">
            <SheetTitle>{{ title }}</SheetTitle>
            <SheetDescription>{{ description }}</SheetDescription>
        </div>
        <slot />
    </SheetContent>
</template>
