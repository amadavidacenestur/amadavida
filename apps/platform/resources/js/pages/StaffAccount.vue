<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { store } from '@/routes/staff';

type AccountRole = 'applicant' | 'professional' | 'assistant';

const props = defineProps<{
    allowedRoles: AccountRole[];
    status?: string;
}>();

const roleLabels: Record<AccountRole, string> = {
    applicant: 'Solicitante / cliente',
    professional: 'Profesional',
    assistant: 'Asistente',
};
const hasRoleOptions = computed(() => props.allowedRoles.length > 1);
const form = useForm({ name: '', email: '', role: props.allowedRoles[0] });

function submit() {
    form.post(store.url(), { onSuccess: () => form.reset() });
}
</script>

<template>
    <Head title="Crear cuenta" />

    <section class="w-full max-w-lg space-y-5 p-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">
                {{
                    hasRoleOptions
                        ? 'Crear cuenta'
                        : 'Crear cuenta de asistente'
                }}
            </h1>
            <p class="mt-2 text-sm text-muted-foreground">
                La persona recibirá un correo de bienvenida para establecer su
                contraseña y confirmar su correo.
            </p>
        </div>

        <p v-if="status" role="status" class="rounded-md border p-3 text-sm">
            {{ status }}
        </p>

        <form class="space-y-4" @submit.prevent="submit">
            <div v-if="hasRoleOptions" class="space-y-2">
                <Label for="account-role">Tipo de cuenta</Label>
                <select
                    id="account-role"
                    v-model="form.role"
                    class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    required
                >
                    <option
                        v-for="role in allowedRoles"
                        :key="role"
                        :value="role"
                    >
                        {{ roleLabels[role] }}
                    </option>
                </select>
            </div>
            <InputError :message="form.errors.role" />

            <div class="space-y-2">
                <Label for="staff-name">Nombre completo</Label>
                <Input
                    id="staff-name"
                    v-model="form.name"
                    autocomplete="name"
                    required
                />
                <InputError :message="form.errors.name" />
            </div>
            <div class="space-y-2">
                <Label for="staff-email">Correo electrónico</Label>
                <Input
                    id="staff-email"
                    v-model="form.email"
                    type="email"
                    autocomplete="email"
                    required
                />
                <InputError :message="form.errors.email" />
            </div>
            <Button type="submit" :disabled="form.processing"
                >Crear cuenta</Button
            >
        </form>
    </section>
</template>
