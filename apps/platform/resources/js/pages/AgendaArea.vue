<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineProps<{ title: string }>();
</script>

<template>
    <Head :title="title" />

    <section class="space-y-2 p-6">
        <h1 class="text-2xl font-semibold tracking-tight">{{ title }}</h1>
        <p class="text-sm text-muted-foreground">
            Esta sección estará disponible cuando se implemente su flujo de
            agendamiento.
        </p>
    </section>
</template>
