<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { clients, create, professionals } from '@/routes/staff';

const props = defineProps<{
    accounts: {
        data: { id: number; name: string; email: string; active: boolean }[];
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    accountRole: 'applicant' | 'professional';
    status?: string | null;
}>();

const isProfessional = props.accountRole === 'professional';
const title = isProfessional ? 'Profesionales' : 'Clientes';
const directory = isProfessional ? professionals() : clients();

setLayoutProps({ breadcrumbs: [{ title, href: directory }] });
</script>

<template>
    <section class="mx-auto grid w-full max-w-5xl gap-5 p-4 sm:p-6">
        <Head :title="title" />
        <header class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold tracking-tight">{{ title }}</h1>
            <Button as-child>
                <Link :href="create({ query: { directory: accountRole } })">
                    <Plus aria-hidden="true" />
                    {{ isProfessional ? 'Nuevo profesional' : 'Nuevo cliente' }}
                </Link>
            </Button>
        </header>

        <p v-if="status" role="status" class="text-sm text-muted-foreground">
            {{ status }}
        </p>

        <p
            v-if="!accounts.data.length"
            class="border-y py-4 text-sm text-muted-foreground"
        >
            {{
                isProfessional
                    ? 'Todavía no hay profesionales registrados.'
                    : 'Todavía no hay clientes registrados.'
            }}
        </p>
        <div v-else class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-y text-muted-foreground">
                    <tr>
                        <th scope="col" class="py-3 pr-4 font-medium">
                            Nombre
                        </th>
                        <th scope="col" class="py-3 pr-4 font-medium">
                            Correo electrónico
                        </th>
                        <th scope="col" class="py-3 font-medium">Estado</th>
                    </tr>
                </thead>
                <tbody class="divide-y border-b">
                    <tr v-for="account in accounts.data" :key="account.id">
                        <th scope="row" class="py-3 pr-4 font-medium">
                            {{ account.name }}
                        </th>
                        <td class="py-3 pr-4">{{ account.email }}</td>
                        <td class="py-3 text-muted-foreground">
                            {{
                                account.active
                                    ? 'Activa'
                                    : 'Pendiente de activación'
                            }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <nav
            v-if="accounts.last_page > 1"
            aria-label="Páginas del listado"
            class="flex flex-wrap items-center gap-3"
        >
            <Button
                v-if="accounts.prev_page_url"
                as-child
                variant="outline"
                size="sm"
            >
                <Link :href="accounts.prev_page_url">Anterior</Link>
            </Button>
            <span class="text-sm text-muted-foreground"
                >Página {{ accounts.current_page }} de
                {{ accounts.last_page }}</span
            >
            <Button
                v-if="accounts.next_page_url"
                as-child
                variant="outline"
                size="sm"
            >
                <Link :href="accounts.next_page_url">Siguiente</Link>
            </Button>
        </nav>
    </section>
</template>
