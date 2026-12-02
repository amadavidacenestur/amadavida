<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Card, CardContent } from '@/components/ui/card';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="flex min-h-svh flex-col items-center justify-center bg-muted px-5 py-10 md:py-16"
    >
        <Link
            :href="home()"
            class="mx-auto mb-6 block rounded-lg p-2 focus-visible:ring-2 focus-visible:ring-ring"
        >
            <img
                class="mix-blend-multiply"
                src="/brand/logo.webp"
                alt="Amada Vida, inicio"
                width="176"
                height="49"
            />
        </Link>

        <Card class="w-full max-w-md shadow-sm">
            <CardContent class="space-y-7 px-6 sm:px-9">
                <header class="space-y-2 text-center">
                    <h1
                        v-if="title"
                        class="font-serif text-3xl text-foreground"
                    >
                        {{ title }}
                    </h1>
                    <p v-if="description" class="text-sm text-muted-foreground">
                        {{ description }}
                    </p>
                </header>
                <slot />
            </CardContent>
        </Card>
    </div>
</template>
