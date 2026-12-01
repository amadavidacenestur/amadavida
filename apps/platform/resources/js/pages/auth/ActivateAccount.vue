<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';

defineOptions({
    layout: {
        title: 'Activa tu cuenta',
        description:
            'Establece tu contraseña para confirmar tu correo electrónico.',
    },
});

const props = defineProps<{ activationUrl: string }>();
const form = useForm({ password: '', password_confirmation: '' });

function submit() {
    form.post(props.activationUrl, {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Activa tu cuenta" />

    <form novalidate class="space-y-5" @submit.prevent="submit">
        <div class="grid gap-2">
            <Label for="activation-password">Contraseña</Label>
            <PasswordInput
                id="activation-password"
                v-model="form.password"
                autocomplete="new-password"
                required
            />
            <InputError :message="form.errors.password" />
        </div>

        <div class="grid gap-2">
            <Label for="activation-confirmation">Confirmar contraseña</Label>
            <PasswordInput
                id="activation-confirmation"
                v-model="form.password_confirmation"
                autocomplete="new-password"
                required
            />
        </div>

        <Button type="submit" class="w-full" :disabled="form.processing">
            Activar cuenta
        </Button>
    </form>
</template>
