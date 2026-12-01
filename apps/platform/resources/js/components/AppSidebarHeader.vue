<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Settings } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { BreadcrumbItem } from '@/types';

const props = withDefaults(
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
const page = usePage();
const mobileTitle = computed(
    () => props.breadcrumbs.at(-1)?.title ?? 'Amada Vida',
);
const parent = computed(
    () =>
        props.breadcrumbs.at(-2) ??
        (page.component.startsWith('settings/')
            ? { title: 'Panel', href: dashboard() }
            : undefined),
);
</script>

<template>
    <header
        class="flex h-16 shrink-0 items-center gap-2 border-b border-sidebar-border/70 bg-background px-4 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4"
    >
        <div class="flex min-w-0 flex-1 items-center gap-2">
            <SidebarTrigger class="-ml-1 hidden md:inline-flex" />
            <Button
                v-if="parent"
                as-child
                variant="ghost"
                size="icon"
                class="-ml-2 size-11 shrink-0 md:hidden"
            >
                <Link
                    :href="parent.href"
                    :aria-label="`Volver a ${parent.title}`"
                >
                    <ArrowLeft aria-hidden="true" />
                </Link>
            </Button>
            <div class="min-w-0">
                <Breadcrumbs
                    v-if="breadcrumbs.length"
                    :breadcrumbs="breadcrumbs"
                    class="hidden md:block"
                />
                <p class="truncate text-sm font-semibold md:hidden">
                    {{ mobileTitle }}
                </p>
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
        <Button
            v-if="actionLink"
            as-child
            class="hidden min-h-11 shrink-0 md:inline-flex"
        >
            <Link :href="actionLink.href">{{ actionLink.title }}</Link>
        </Button>
    </header>
</template>
