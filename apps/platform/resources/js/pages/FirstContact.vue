<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { verifyVisitor } from '@/lib/turnstile';
import { appointments } from '@/routes/agenda';
import { store } from '@/routes/intake';

defineOptions({
    layout: {
        title: 'Primer contacto',
        description:
            'El equipo de Amada Vida se comunicará contigo para orientarte y coordinar la entrevista inicial.',
        showCareSteps: true,
    },
});

const props = defineProps<{
    received: boolean;
    dataUseNotice: string;
    dataUseNoticeVersion: string;
    turnstileEnabled: boolean;
    turnstileSiteKey: string | null;
    turnstileAction: string;
}>();
const form = useForm({
    name: '',
    email: '',
    whatsapp: '',
    reason: '',
    accepts_data_use: false,
    data_use_notice_version: props.dataUseNoticeVersion,
    turnstile_token: '',
});

const widget = ref<HTMLElement | null>(null);
const verifying = ref(false);
const contactForm = ref<HTMLFormElement | null>(null);
const receipt = ref<HTMLElement | null>(null);

async function submit() {
    if (verifying.value || form.processing) return;
    form.clearErrors('turnstile_token');

    if (props.turnstileEnabled) {
        const container = widget.value;
        if (!container || !props.turnstileSiteKey) {
            form.setError(
                'turnstile_token',
                'La verificación de seguridad está temporalmente indisponible.',
            );
            return;
        }

        verifying.value = true;
        try {
            form.turnstile_token = await verifyVisitor(
                container,
                props.turnstileSiteKey,
                props.turnstileAction,
            );
        } catch {
            form.setError(
                'turnstile_token',
                'No pudimos verificar el envío. Intenta de nuevo.',
            );
            return;
        } finally {
            verifying.value = false;
        }

        if (!container.isConnected) return;
    }

    form.post(store.url(), {
        onSuccess: async () => {
            form.reset();
            await nextTick();
            receipt.value?.focus();
        },
        onError: async () => {
            await nextTick();
            contactForm.value
                ?.querySelector<HTMLElement>('[aria-invalid="true"]')
                ?.focus();
        },
        onFinish: () => {
            form.turnstile_token = '';
        },
    });
}
</script>

<template>
    <Head title="Primer contacto" />

    <p
        v-if="received"
        ref="receipt"
        tabindex="-1"
        role="status"
        class="border-l-2 border-primary pl-4"
    >
        Recibimos tu solicitud. El equipo de Amada Vida se comunicará contigo
        para dar el primer paso.
    </p>
    <form
        novalidate
        v-else
        ref="contactForm"
        class="grid gap-5"
        @submit.prevent="submit"
    >
        <div class="grid gap-2">
            <Label for="contact-name">Nombre completo</Label>
            <Input
                id="contact-name"
                v-model="form.name"
                :aria-invalid="Boolean(form.errors.name)"
                :aria-describedby="
                    form.errors.name ? 'contact-name-error' : undefined
                "
                class="h-12 bg-background"
                autocomplete="name"
                maxlength="255"
                required
            />
            <InputError id="contact-name-error" :message="form.errors.name" />
        </div>
        <div class="grid gap-2">
            <Label for="contact-email">Correo electrónico</Label>
            <Input
                id="contact-email"
                v-model="form.email"
                :aria-invalid="Boolean(form.errors.email)"
                :aria-describedby="
                    form.errors.email ? 'contact-email-error' : undefined
                "
                class="h-12 bg-background"
                type="email"
                autocomplete="email"
                maxlength="255"
                required
            />
            <InputError id="contact-email-error" :message="form.errors.email" />
        </div>
        <div class="grid gap-2">
            <Label for="contact-whatsapp">Número de WhatsApp</Label>
            <Input
                id="contact-whatsapp"
                v-model="form.whatsapp"
                :aria-invalid="Boolean(form.errors.whatsapp)"
                :aria-describedby="
                    form.errors.whatsapp ? 'contact-whatsapp-error' : undefined
                "
                class="h-12 bg-background"
                type="tel"
                autocomplete="tel"
                maxlength="30"
                placeholder="+593 ..."
                required
            />
            <InputError
                id="contact-whatsapp-error"
                :message="form.errors.whatsapp"
            />
        </div>
        <div class="grid gap-2">
            <Label for="contact-reason">Motivo de consulta</Label>
            <p id="contact-reason-hint" class="text-sm text-muted-foreground">
                Describe brevemente qué te gustaría consultar. Puedes reservar
                los detalles personales para la entrevista.
            </p>
            <textarea
                id="contact-reason"
                v-model="form.reason"
                rows="4"
                maxlength="1000"
                :aria-describedby="
                    form.errors.reason
                        ? 'contact-reason-hint contact-reason-error'
                        : 'contact-reason-hint'
                "
                :aria-invalid="Boolean(form.errors.reason)"
                required
                class="rounded-md border border-input bg-background px-3 py-2 text-base focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            />
            <InputError
                id="contact-reason-error"
                :message="form.errors.reason"
            />
        </div>
        <fieldset class="grid gap-3 border-t pt-4">
            <legend class="font-serif text-xl">Uso de tus datos</legend>
            <p id="data-use-notice" class="text-sm text-muted-foreground">
                {{ dataUseNotice }}
            </p>
            <p class="text-sm text-muted-foreground">
                Si tienes dudas, escríbenos a
                <a
                    href="mailto:amadavida.ec@gmail.com"
                    class="font-medium text-primary"
                    >amadavida.ec@gmail.com</a
                >.
            </p>
            <div
                class="flex min-h-11 items-start gap-3 rounded-md bg-accent px-3 py-2.5"
            >
                <Checkbox
                    id="accept-data-use"
                    v-model="form.accepts_data_use"
                    required
                    :aria-describedby="
                        form.errors.accepts_data_use
                            ? 'data-use-notice data-use-error'
                            : 'data-use-notice'
                    "
                    :aria-invalid="Boolean(form.errors.accepts_data_use)"
                    class="mt-0.5 size-5"
                />
                <Label for="accept-data-use" class="leading-5"
                    >Acepto el uso de mis datos para responder a esta solicitud
                    y coordinar la entrevista inicial.</Label
                >
            </div>
            <InputError
                id="data-use-error"
                :message="form.errors.accepts_data_use"
            />
            <InputError :message="form.errors.data_use_notice_version" />
        </fieldset>
        <div v-if="turnstileEnabled" class="grid gap-2">
            <p class="text-xs text-muted-foreground">
                Este formulario usa Cloudflare Turnstile para prevenir envíos
                automatizados.
                <a
                    href="https://www.cloudflare.com/turnstile-privacy-policy/"
                    class="font-medium text-primary"
                    >Aviso de privacidad de Turnstile</a
                >
            </p>
            <div ref="widget" />
            <div aria-live="polite">
                <InputError :message="form.errors.turnstile_token" />
            </div>
        </div>
        <Button
            type="submit"
            class="min-h-12 w-full sm:w-auto sm:justify-self-start"
            :disabled="form.processing || verifying"
        >
            {{
                verifying
                    ? 'Verificando…'
                    : form.processing
                      ? 'Enviando…'
                      : 'Enviar solicitud'
            }}
        </Button>
    </form>
    <p class="text-sm text-muted-foreground">
        ¿Ya tienes cuenta?
        <Link
            :href="appointments()"
            class="font-medium text-primary hover:text-primary/80"
        >
            Ir a Mis citas
        </Link>
    </p>
</template>
