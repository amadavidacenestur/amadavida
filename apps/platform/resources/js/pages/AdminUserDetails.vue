<script setup lang="ts">
import { Head, setLayoutProps, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { useMobileViewport } from '@/composables/useMobileViewport';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetClose,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Label } from '@/components/ui/label';
import { accountRoles, formatLastLogin } from '@/lib/adminUsers';
import type { AdminUser } from '@/lib/adminUsers';
import { index, resetAuthentication, show } from '@/routes/admin/users';

const props = defineProps<{
    account: AdminUser;
    canResetAuthentication: boolean;
    status?: string | null;
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Usuarios', href: index() },
        { title: props.account.name, href: show(props.account.id) },
    ],
});

const open = ref(false);
const isMobile = useMobileViewport();
const form = useForm({ method: 'two-factor', password: '' });
watch(open, (value) => {
    if (!value) form.resetAndClearErrors('password');
});

function prepare(method: 'two-factor' | 'passkeys') {
    form.resetAndClearErrors();
    form.method = method;
    open.value = true;
}

function confirmReset() {
    form.patch(resetAuthentication.url(props.account.id), {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head :title="account.name" />
    <section class="grid max-w-3xl gap-6 p-4 sm:p-8">
        <header>
            <h1 class="text-xl font-semibold">{{ account.name }}</h1>
            <p class="text-sm text-muted-foreground">{{ account.email }}</p>
        </header>
        <p v-if="status" role="status" class="text-sm text-primary">
            {{ status }}
        </p>
        <dl class="grid gap-3 border-y py-4 sm:grid-cols-3">
            <div>
                <dt class="text-sm text-muted-foreground">Rol</dt>
                <dd>{{ accountRoles[account.role] }}</dd>
            </div>
            <div>
                <dt class="text-sm text-muted-foreground">Cuenta</dt>
                <dd>{{ account.active ? 'Activa' : 'Por activar' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-muted-foreground">
                    Último inicio de sesión
                </dt>
                <dd>
                    {{ formatLastLogin(account.lastLoginAt) }}
                </dd>
            </div>
        </dl>
        <section class="grid gap-3">
            <h2 class="font-semibold">Métodos de acceso</h2>
            <div
                class="grid gap-3 border-b pb-3 sm:flex sm:items-center sm:justify-between"
            >
                <div>
                    <h3>Autenticación de dos factores (TFA)</h3>
                    <p class="text-sm text-muted-foreground">
                        {{ account.twoFactor ? 'Configurada' : 'Desactivada' }}
                    </p>
                </div>
                <Button
                    v-if="canResetAuthentication"
                    variant="outline"
                    class="min-h-11 w-full sm:w-fit"
                    :disabled="!account.twoFactor"
                    @click="prepare('two-factor')"
                    >Restablecer TFA</Button
                >
            </div>
            <div
                class="grid gap-3 border-b pb-3 sm:flex sm:items-center sm:justify-between"
            >
                <div>
                    <h3>Claves de acceso (passkeys)</h3>
                    <p class="text-sm text-muted-foreground">
                        {{ account.passkeyCount }} registradas
                    </p>
                </div>
                <Button
                    v-if="canResetAuthentication"
                    variant="outline"
                    class="min-h-11 w-full sm:w-fit"
                    :disabled="!account.passkeyCount"
                    @click="prepare('passkeys')"
                    >Eliminar claves de acceso</Button
                >
            </div>
            <p
                v-if="!canResetAuthentication"
                class="text-sm text-muted-foreground"
            >
                Cada administrador gestiona sus propios métodos en Configuración
                → Seguridad.
            </p>
        </section>

        <Sheet v-model:open="open">
            <SheetContent
                :side="isMobile ? 'bottom' : 'right'"
                class="max-h-dvh overflow-y-auto p-4 md:max-w-lg md:p-6"
                :class="
                    isMobile
                        ? 'rounded-t-xl pb-[max(1rem,env(safe-area-inset-bottom))]'
                        : ''
                "
            >
                <SheetHeader>
                    <SheetTitle>{{
                        form.method === 'two-factor'
                            ? 'Restablecer TFA'
                            : 'Eliminar claves de acceso'
                    }}</SheetTitle>
                    <SheetDescription>
                        {{
                            form.method === 'two-factor'
                                ? 'Se eliminarán el segundo factor y los códigos de recuperación de esta cuenta.'
                                : 'Se eliminarán todas las claves de acceso registradas en esta cuenta.'
                        }}
                        Confirma con tu contraseña de administrador.
                    </SheetDescription>
                </SheetHeader>
                <form
                    novalidate
                    class="grid gap-4"
                    @submit.prevent="confirmReset"
                >
                    <div class="grid gap-2">
                        <Label for="administrator-password"
                            >Tu contraseña</Label
                        >
                        <PasswordInput
                            id="administrator-password"
                            v-model="form.password"
                            autocomplete="current-password"
                        />
                        <InputError :message="form.errors.password" />
                    </div>
                    <SheetFooter>
                        <SheetClose as-child
                            ><Button
                                type="button"
                                variant="outline"
                                :disabled="form.processing"
                                >Cancelar</Button
                            ></SheetClose
                        >
                        <Button
                            type="submit"
                            variant="destructive"
                            :disabled="form.processing"
                            >Confirmar restablecimiento</Button
                        >
                    </SheetFooter>
                </form>
            </SheetContent>
        </Sheet>
    </section>
</template>
