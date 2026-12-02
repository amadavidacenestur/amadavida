<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
    showCareSteps?: boolean;
}>();

const careSteps = [
    {
        title: 'Primer contacto',
        icon: 'M3 13v-2a9 9 0 1 1 18 0v2m-18 0v3a2 2 0 0 0 2 2h2v-6H5a2 2 0 0 0-2 2m18-1v3a2 2 0 0 1-2 2h-2v-6h2a2 2 0 0 1 2 2m-2 4v1a2 2 0 0 1-2 2h-4',
    },
    {
        title: 'Entrevista inicial',
        icon: 'M8 6H6a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-2M8 4h8v4H8zM8 12h8m-8 4h6',
    },
    {
        title: 'Plan de atención',
        icon: 'M7 6h13M7 12h13M7 18h13M3 6h.01M3 12h.01M3 18h.01',
    },
];
</script>

<template>
    <div
        class="min-h-svh bg-background lg:grid lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)]"
    >
        <div
            class="border-b bg-accent px-4 py-3 sm:px-8 sm:py-5 lg:flex lg:flex-col lg:justify-center lg:border-r lg:border-b-0 lg:px-12 lg:py-12"
        >
            <div class="mx-auto grid w-full max-w-md gap-3 sm:gap-6">
                <Link :href="home()" class="mx-auto w-fit rounded-sm lg:mx-0">
                    <img
                        src="/brand/logo.webp"
                        alt="Amada Vida"
                        class="h-12 w-auto object-contain mix-blend-multiply sm:h-16"
                    />
                </Link>
                <p
                    class="hidden font-serif text-4xl leading-tight tracking-tight lg:block xl:text-5xl"
                >
                    Dónde el caos encuentra su propósito
                </p>
                <ol
                    v-if="showCareSteps"
                    aria-label="Recorrido de atención"
                    class="grid grid-cols-3 gap-1 text-center text-xs sm:gap-3 sm:text-sm lg:grid-cols-1 lg:border-t lg:pt-5 lg:text-left"
                >
                    <li
                        v-for="(step, index) in careSteps"
                        :key="step.title"
                        :aria-current="index === 0 ? 'step' : undefined"
                        :class="[
                            'flex flex-col items-center gap-1 leading-tight lg:flex-row lg:gap-2.5',
                            index === 0
                                ? 'font-semibold text-primary'
                                : 'text-muted-foreground',
                        ]"
                    >
                        <span
                            class="relative isolate grid size-8 shrink-0 place-items-center text-primary before:absolute before:-z-10 before:size-6 before:translate-x-1 before:translate-y-1 before:rounded-full before:bg-primary/15"
                            aria-hidden="true"
                        >
                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.45"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                class="size-6"
                            >
                                <path :d="step.icon" />
                            </svg>
                        </span>
                        {{ step.title }}
                    </li>
                </ol>
            </div>
        </div>

        <main
            class="flex min-w-0 items-center justify-center px-4 py-6 sm:px-8 sm:py-8 lg:py-12"
        >
            <div
                :class="[
                    'grid w-full min-w-0 gap-5 sm:gap-6',
                    showCareSteps ? 'max-w-xl' : 'max-w-md',
                ]"
            >
                <header
                    v-if="title || description"
                    class="grid gap-2 border-b pb-5"
                >
                    <h1
                        v-if="title"
                        class="font-serif text-3xl leading-tight tracking-tight sm:text-5xl"
                    >
                        {{ title }}
                    </h1>
                    <p v-if="description" class="text-sm text-muted-foreground">
                        {{ description }}
                    </p>
                </header>
                <slot />
            </div>
        </main>
    </div>
</template>
