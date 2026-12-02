<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import MobileBottomNavigation from '@/components/MobileBottomNavigation.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import { Toaster } from '@/components/ui/sonner';
import type { BreadcrumbItem, PageAction } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
    settingsLink?: BreadcrumbItem | null;
    actionLink?: PageAction | null;
    headerDescription?: string;
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent
            variant="sidebar"
            :class="
                actionLink
                    ? 'min-w-0 overflow-x-clip pb-[calc(8.5rem+env(safe-area-inset-bottom))] md:pb-0'
                    : 'min-w-0 overflow-x-clip pb-[calc(4.5rem+env(safe-area-inset-bottom))] md:pb-0'
            "
        >
            <AppSidebarHeader
                :breadcrumbs="breadcrumbs"
                :settings-link="settingsLink"
                :action-link="actionLink"
                :header-description="headerDescription"
            />
            <slot />
        </AppContent>
        <MobileBottomNavigation :action-link="actionLink" />
        <Toaster
            :mobile-offset="{
                bottom: 'calc(4.5rem + env(safe-area-inset-bottom))',
            }"
        />
    </AppShell>
</template>
