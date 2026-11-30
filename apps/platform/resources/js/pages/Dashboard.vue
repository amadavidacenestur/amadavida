<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Card, CardContent } from '@/components/ui/card';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Panel', href: dashboard() }],
    },
});
</script>

<template>
    <Head title="Panel" />

    <section class="p-4 sm:p-8">
        <Card class="max-w-3xl bg-muted">
            <CardContent class="space-y-4 px-6 sm:px-9">
                <AppLogoIcon />
                <h1 class="font-serif text-3xl sm:text-4xl">
                    Bienvenido a Amada Vida
                </h1>
                <p class="text-muted-foreground">
                    Utiliza el menú para acceder a las funciones de tu cuenta.
                </p>
            </CardContent>
        </Card>
    </section>
</template>
