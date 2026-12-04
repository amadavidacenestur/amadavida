<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Bell, Settings } from '@lucide/vue';
import { computed } from 'vue';
import { usePlatformUpdates } from '@/composables/usePlatformUpdates';
import { toUrl } from '@/lib/utils';
import { Button } from '@/components/ui/button';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as notifications } from '@/routes/notifications';
import type { BreadcrumbItem, PageAction } from '@/types';

const props = withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
        settingsLink?: BreadcrumbItem | null;
        actionLink?: PageAction | null;
        headerDescription?: string;
    }>(),
    {
        breadcrumbs: () => [],
    },
);
const page = usePage();
const canSeeNotifications = ['assistant', 'professional', 'applicant'].includes(
    page.props.auth.user.role,
);

if (canSeeNotifications) usePlatformUpdates();

const mobileTitle = computed(
    () => props.breadcrumbs.at(-1)?.title ?? 'Amada Vida',
);
const parent = computed(
    () =>
        props.breadcrumbs.at(-2) ??
        (page.component.startsWith('settings/')
            ? { title: 'Panel', href: dashboard() }
            : undefined),
);
function returnToParent(event: MouseEvent) {
    if (
        !parent.value ||
        event.defaultPrevented ||
        event.button !== 0 ||
        event.metaKey ||
        event.ctrlKey ||
        event.shiftKey ||
        event.altKey
    )
        return;

    const { navigation } = window as Window & {
        navigation?: {
            canGoBack: boolean;
            currentEntry: { index: number } | null;
            entries(): { url: string | null }[];
        };
    };
    const index = navigation?.currentEntry?.index;
    if (!navigation?.canGoBack || index === undefined || index < 1) return;

    const previous = navigation.entries()[index - 1]?.url;
    if (!previous) return;

    const destination = new URL(
        toUrl(parent.value.href),
        window.location.origin,
    );
    const origin = new URL(previous);
    if (
        origin.origin !== destination.origin ||
        origin.pathname !== destination.pathname
    )
        return;

    event.preventDefault();
    window.history.back();
}
</script>

<template>
    <header
        class="flex h-16 shrink-0 items-center gap-2 border-b border-sidebar-border/70 bg-background px-4 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4"
    >
        <div class="flex min-w-0 flex-1 items-center gap-2">
            <SidebarTrigger class="-ml-1 hidden md:inline-flex" />
            <Button
                v-if="parent"
                as-child
                variant="ghost"
                size="icon"
                class="-ml-2 size-11 shrink-0 md:hidden"
            >
                <Link
                    :href="parent.href"
                    :aria-label="`Volver a ${parent.title}`"
                    @click="returnToParent"
                >
                    <ArrowLeft aria-hidden="true" />
                </Link>
            </Button>
            <div class="min-w-0">
                <Breadcrumbs
                    v-if="breadcrumbs.length"
                    :breadcrumbs="breadcrumbs"
                    class="hidden md:block"
                />
                <p class="truncate text-sm font-semibold md:hidden">
                    {{ mobileTitle }}
                </p>
                <p
                    v-if="headerDescription"
                    class="text-xs text-muted-foreground"
                >
                    {{ headerDescription }}
                </p>
            </div>
        </div>
        <Button
            v-if="canSeeNotifications"
            as-child
            variant="ghost"
            size="icon"
            class="size-11 shrink-0"
        >
            <Link
                :href="notifications()"
                class="relative"
                :aria-label="`Notificaciones (${page.props.unreadNotificationCount} sin leer)`"
            >
                <Bell aria-hidden="true" />
                <span
                    v-if="page.props.unreadNotificationCount"
                    aria-hidden="true"
                    class="absolute top-0.5 right-0.5 min-w-4 rounded-full bg-primary px-1 text-center text-[0.625rem] text-primary-foreground"
                >
                    {{
                        page.props.unreadNotificationCount > 99
                            ? '99+'
                            : page.props.unreadNotificationCount
                    }}
                </span>
            </Link>
        </Button>
        <Button
            v-if="settingsLink"
            as-child
            size="sm"
            variant="outline"
            class="shrink-0"
        >
            <Link :href="settingsLink.href">
                <Settings aria-hidden="true" />
                <span class="sr-only sm:not-sr-only">{{
                    settingsLink.title
                }}</span>
            </Link>
        </Button>
        <Button
            v-if="actionLink"
            as-child
            class="hidden min-h-11 shrink-0 md:inline-flex"
        >
            <Link :href="actionLink.href">{{ actionLink.title }}</Link>
        </Button>
    </header>
</template>
