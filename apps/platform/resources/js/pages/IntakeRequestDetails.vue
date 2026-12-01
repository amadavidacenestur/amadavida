<script setup lang="ts">
import { Head, setLayoutProps } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { index, show } from '@/routes/intake';
import { describeMoment } from '@/lib/localDate';

const props = defineProps<{
    intake: {
        id: number;
        name: string;
        email: string;
        whatsapp: string;
        received_at: string | null;
        reason: string;
    };
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Solicitudes', href: index() },
        { title: 'Detalle de solicitud', href: show(props.intake.id) },
    ],
});

const whatsappUrl = /^\+[1-9]\d+$/.test(props.intake.whatsapp)
    ? `https://wa.me/${props.intake.whatsapp.slice(1)}`
    : null;
</script>

<template>
    <section class="mx-auto grid w-full max-w-3xl gap-6 p-4 sm:p-6">
        <Head title="Detalle de solicitud" />
        <h1 class="text-xl font-semibold wrap-anywhere">{{ intake.name }}</h1>
        <dl class="grid gap-4 text-sm">
            <div v-if="intake.received_at">
                <dt class="text-muted-foreground">Recibida</dt>
                <dd>
                    <time :datetime="intake.received_at">{{
                        describeMoment(intake.received_at)
                    }}</time>
                </dd>
            </div>
            <div>
                <dt class="text-muted-foreground">Correo electrónico</dt>
                <dd class="wrap-anywhere">{{ intake.email }}</dd>
            </div>
            <div>
                <dt class="text-muted-foreground">WhatsApp</dt>
                <dd>{{ intake.whatsapp }}</dd>
            </div>
            <div>
                <dt class="text-muted-foreground">Motivo de consulta</dt>
                <dd class="wrap-anywhere whitespace-pre-wrap">
                    {{ intake.reason }}
                </dd>
            </div>
        </dl>
        <div class="grid gap-2 border-t pt-5 sm:flex">
            <Button
                v-if="whatsappUrl"
                as-child
                class="min-h-11 w-full sm:w-auto"
            >
                <a :href="whatsappUrl">Abrir WhatsApp</a>
            </Button>
            <Button
                as-child
                variant="outline"
                class="min-h-11 w-full sm:w-auto"
            >
                <a :href="`mailto:${intake.email}`">Enviar correo</a>
            </Button>
        </div>
    </section>
</template>
