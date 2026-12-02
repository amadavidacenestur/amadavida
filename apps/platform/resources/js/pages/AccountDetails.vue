<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import StatusIcon from '@/components/StatusIcon.vue';
import { Button } from '@/components/ui/button';
import {
    clients,
    professionals,
    showClient,
    showProfessional,
} from '@/routes/staff';
import { internalAppointments } from '@/routes/agenda';
import { accountStatus, appointmentLink } from '@/lib/accountDirectory';

const props = defineProps<{
    account: { id: number; name: string; email: string; active: boolean };
    accountRole: 'applicant' | 'professional';
}>();

const isProfessional = props.accountRole === 'professional';
const title = isProfessional
    ? 'Detalle del profesional'
    : 'Detalle del cliente';
setLayoutProps({
    breadcrumbs: [
        isProfessional
            ? { title: 'Profesionales', href: professionals() }
            : { title: 'Clientes', href: clients() },
        {
            title,
            href: (isProfessional ? showProfessional : showClient)(
                props.account.id,
            ),
        },
    ],
});
</script>

<template>
    <section class="mx-auto grid w-full max-w-3xl gap-6 p-4 sm:p-6">
        <Head :title="title" />
        <h1 class="text-xl font-semibold wrap-anywhere">{{ account.name }}</h1>
        <dl class="grid gap-4 text-sm">
            <div>
                <dt class="text-muted-foreground">Correo electrónico</dt>
                <dd class="wrap-anywhere">{{ account.email }}</dd>
            </div>
            <div>
                <dt class="mb-1 text-muted-foreground">Estado de la cuenta</dt>
                <dd>
                    <StatusIcon
                        v-bind="accountStatus(account.active)"
                        show-label
                    />
                </dd>
            </div>
        </dl>
        <div class="grid gap-3 border-t pt-5">
            <h2 v-if="isProfessional" class="text-lg font-semibold">
                Gestión del profesional
            </h2>
            <div class="grid gap-2 sm:flex">
                <Button as-child class="min-h-11 w-full sm:w-auto">
                    <Link :href="appointmentLink(account.id, isProfessional)"
                        >Registrar cita</Link
                    >
                </Button>
                <Button
                    v-if="isProfessional"
                    as-child
                    variant="outline"
                    class="min-h-11 w-full sm:w-auto"
                >
                    <Link
                        :href="
                            internalAppointments({
                                query: { professional_id: account.id },
                            })
                        "
                        >Ver citas</Link
                    >
                </Button>
            </div>
        </div>
    </section>
</template>
