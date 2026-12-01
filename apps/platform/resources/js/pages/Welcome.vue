<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { dashboard, login } from '@/routes';
import { create as firstContact } from '@/routes/intake';
</script>

<template>
    <Head title="Portal de atención" />

    <main
        class="grid min-h-svh content-center justify-items-center bg-muted px-6 py-16 text-center"
    >
        <img
            class="mb-8 mix-blend-multiply"
            src="/brand/logo.webp"
            alt="Amada Vida"
            width="200"
            height="56"
        />
        <h1
            class="font-serif text-4xl leading-tight tracking-tight sm:text-6xl"
        >
            Portal de atención
        </h1>
        <p class="mt-4 max-w-md text-lg text-muted-foreground">
            Accede a tu cuenta de Amada Vida.
        </p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <Button v-if="$page.props.auth.user" as-child>
                <Link :href="dashboard()">Ir al panel</Link>
            </Button>
            <template v-else>
                <Button as-child>
                    <Link :href="login()">Iniciar sesión</Link>
                </Button>
                <Button variant="outline" as-child>
                    <Link :href="firstContact()"
                        >Solicitar primer contacto</Link
                    >
                </Button>
            </template>
        </div>
    </main>
</template>
