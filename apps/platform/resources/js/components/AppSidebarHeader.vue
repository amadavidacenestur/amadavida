<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Settings } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
        settingsLink?: BreadcrumbItem | null;
        actionLink?: BreadcrumbItem | null;
        headerDescription?: string;
    }>(),
    {
        breadcrumbs: () => [],
    },
);
</script>

<template>
    <header
        class="flex h-16 shrink-0 items-center gap-2 border-b border-sidebar-border/70 px-6 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4"
    >
        <div class="flex min-w-0 flex-1 items-center gap-2">
            <SidebarTrigger class="-ml-1" />
            <div v-if="breadcrumbs.length || headerDescription" class="min-w-0">
                <Breadcrumbs
                    v-if="breadcrumbs.length"
                    :breadcrumbs="breadcrumbs"
                />
                <p
                    v-if="headerDescription"
                    class="text-xs text-muted-foreground"
                >
                    {{ headerDescription }}
                </p>
            </div>
        </div>
        <Button
            v-if="settingsLink"
            as-child
            size="sm"
            variant="outline"
            class="shrink-0"
        >
            <Link :href="settingsLink.href">
                <Settings aria-hidden="true" />
                <span class="sr-only sm:not-sr-only">{{
                    settingsLink.title
                }}</span>
            </Link>
        </Button>
        <Button v-if="actionLink" as-child class="min-h-11 shrink-0">
            <Link :href="actionLink.href">{{ actionLink.title }}</Link>
        </Button>
    </header>
</template>
