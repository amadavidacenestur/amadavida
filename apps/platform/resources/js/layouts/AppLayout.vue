<script setup lang="ts">
import AppLayout from '@/layouts/app/AppSidebarLayout.vue';
import type { BreadcrumbItem, PageAction } from '@/types';

const {
    breadcrumbs = [],
    settingsLink,
    actionLink,
    headerDescription,
} = defineProps<{
    breadcrumbs?: BreadcrumbItem[];
    settingsLink?: BreadcrumbItem | null;
    actionLink?: PageAction | null;
    headerDescription?: string;
}>();
</script>

<template>
    <AppLayout
        :breadcrumbs="breadcrumbs"
        :settings-link="settingsLink"
        :action-link="actionLink"
        :header-description="headerDescription"
    >
        <slot />
    </AppLayout>
</template>
