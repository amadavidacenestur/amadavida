<script setup lang="ts">
import { Mail, MessageCircle } from '@lucide/vue';
import { Button } from '@/components/ui/button';

defineProps<{
    reason: string | null;
    contact: { email: string; whatsapp: string };
}>();
</script>

<template>
    <div class="grid gap-3">
        <div
            class="-mx-4 grid gap-2 border-l-2 border-primary/40 bg-muted px-4 py-4 sm:-mx-6 sm:px-6"
        >
            <p class="font-semibold">Motivo de consulta</p>
            <p
                class="text-sm leading-relaxed wrap-anywhere whitespace-pre-wrap"
            >
                {{ reason || 'Sin motivo registrado' }}
            </p>
        </div>
        <div class="grid auto-rows-[4.5rem] grid-cols-2 gap-2">
            <Button
                v-if="/^\+[1-9]\d+$/.test(contact.whatsapp)"
                as-child
                variant="outline"
                class="h-full w-full flex-col gap-1 whitespace-normal"
            >
                <a :href="`https://wa.me/${contact.whatsapp.slice(1)}`">
                    <MessageCircle aria-hidden="true" /> WhatsApp
                </a>
            </Button>
            <Button
                as-child
                variant="outline"
                class="h-full w-full flex-col gap-1 whitespace-normal"
            >
                <a :href="`mailto:${contact.email}`"
                    ><Mail aria-hidden="true" /> Enviar correo</a
                >
            </Button>
        </div>
    </div>
</template>
