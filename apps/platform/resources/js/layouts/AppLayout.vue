<script setup lang="ts">
import AppLayout from '@/layouts/app/AppSidebarLayout.vue';
import type { BreadcrumbItem } from '@/types';

const {
    breadcrumbs = [],
    settingsLink,
    headerDescription,
} = defineProps<{
    breadcrumbs?: BreadcrumbItem[];
    settingsLink?: BreadcrumbItem | null;
    headerDescription?: string;
}>();
</script>

<template>
    <AppLayout
        :breadcrumbs="breadcrumbs"
        :settings-link="settingsLink"
        :header-description="headerDescription"
    >
        <slot />
    </AppLayout>
</template>
