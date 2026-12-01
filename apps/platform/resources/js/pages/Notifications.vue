<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Bell, ChevronRight } from '@lucide/vue';
import { ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { index, open, readAll, settings } from '@/routes/notifications';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Notificaciones', href: index() }],
        settingsLink: { title: 'Configurar notificaciones', href: settings() },
    },
});

defineProps<{
    notifications: {
        data: {
            id: string;
            title: string;
            createdAt: string | null;
            read: boolean;
        }[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
}>();

const busy = ref(false);
const dateFormat = new Intl.DateTimeFormat('es-EC', {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: 'America/Guayaquil',
});

function markAll() {
    router.visit(readAll(), {
        preserveScroll: true,
        onStart: () => {
            busy.value = true;
        },
        onFinish: () => {
            busy.value = false;
        },
    });
}
</script>

<template>
    <Head title="Notificaciones" />
    <section class="mx-auto grid w-full max-w-3xl gap-4 p-4 sm:p-6">
        <h1 class="sr-only">Notificaciones</h1>
        <Button
            v-if="$page.props.unreadNotificationCount"
            variant="outline"
            type="button"
            class="min-h-11 w-full sm:w-fit"
            :disabled="busy"
            @click="markAll"
            >Marcar todas como leídas</Button
        >
        <p
            v-if="!notifications.data.length"
            class="py-8 text-center text-sm text-muted-foreground"
        >
            Todavía no tienes notificaciones.
        </p>
        <ul v-else class="grid gap-3">
            <li v-for="entry in notifications.data" :key="entry.id">
                <Link
                    :href="open(entry.id)"
                    as="button"
                    type="button"
                    class="grid min-h-20 w-full grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-3 rounded-xl border p-3 text-left text-sm hover:bg-accent/50 focus-visible:ring-2 focus-visible:ring-ring"
                >
                    <span
                        class="grid size-10 place-items-center rounded-full bg-accent text-primary"
                        ><Bell class="size-5" aria-hidden="true"
                    /></span>
                    <span class="grid gap-1">
                        <span class="font-semibold">{{ entry.title }}</span>
                        <time
                            v-if="entry.createdAt"
                            :datetime="entry.createdAt"
                            class="text-xs text-muted-foreground"
                            >{{
                                dateFormat.format(new Date(entry.createdAt))
                            }}</time
                        >
                        <Badge v-if="!entry.read">Sin leer</Badge>
                    </span>
                    <ChevronRight
                        class="size-4 text-muted-foreground"
                        aria-hidden="true"
                    />
                </Link>
            </li>
        </ul>
        <nav
            v-if="notifications.prev_page_url || notifications.next_page_url"
            aria-label="Páginas de notificaciones"
            class="grid gap-2 sm:flex"
        >
            <Button
                v-if="notifications.prev_page_url"
                as-child
                variant="outline"
                class="min-h-11"
            >
                <Link :href="notifications.prev_page_url">Anterior</Link>
            </Button>
            <Button
                v-if="notifications.next_page_url"
                as-child
                variant="outline"
                class="min-h-11"
            >
                <Link :href="notifications.next_page_url">Siguiente</Link>
            </Button>
        </nav>
    </section>
</template>
