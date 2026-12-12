<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { Download, Ellipsis, LogOut, Plus, Settings } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { internalAppointments } from '@/routes/agenda';
import { index as patients } from '@/routes/clinicalRecords';
import { dashboard, logout } from '@/routes';
import { edit } from '@/routes/profile';
import { install } from '@/routes/platform-app';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { usePlatformNavigation } from '@/composables/usePlatformNavigation';
import type { NavItem, PageAction } from '@/types';

defineProps<{ actionLink?: PageAction | null }>();
const { mainNavItems } = usePlatformNavigation();
const page = usePage();
const open = ref(false);
const primaryItems = computed(() => {
    if (page.props.auth.user.role !== 'professional')
        return mainNavItems.value.slice(0, 3);

    return [dashboard(), patients(), internalAppointments()].flatMap((route) =>
        mainNavItems.value.filter(
            (item) =>
                (typeof item.href === 'string' ? item.href : item.href.url) ===
                route.url,
        ),
    );
});
const secondaryItems = computed(() => [
    ...mainNavItems.value.filter((item) => !primaryItems.value.includes(item)),
    { title: 'Perfil y configuración', href: edit(), icon: Settings },
    { title: 'Instalar aplicación', href: install(), icon: Download },
]);
const { isCurrentNavItem } = useCurrentUrl();

function isActive(item: NavItem) {
    return isCurrentNavItem(
        item.href,
        [...primaryItems.value, ...secondaryItems.value].map(
            ({ href }) => href,
        ),
    );
}
</script>

<template>
    <Button
        v-if="actionLink && !actionLink.showInMobileHeader"
        as-child
        :size="actionLink.showMobileLabel ? 'lg' : 'icon'"
        class="fixed right-4 bottom-[calc(5.25rem+env(safe-area-inset-bottom))] z-30 rounded-full shadow-md md:hidden"
        :class="actionLink.showMobileLabel ? 'h-14 px-5' : 'size-14'"
    >
        <Link
            :href="actionLink.href"
            :aria-label="actionLink.title"
            :title="actionLink.title"
        >
            <Plus class="size-6" aria-hidden="true" />
            <span v-if="actionLink.showMobileLabel">{{
                actionLink.title
            }}</span>
        </Link>
    </Button>
    <nav
        aria-label="Navegación principal móvil"
        class="fixed inset-x-0 bottom-0 z-30 border-t bg-background px-2 pb-[env(safe-area-inset-bottom)] md:hidden"
    >
        <ul class="flex min-h-16 items-stretch justify-around gap-1 py-1">
            <li
                v-for="item in primaryItems"
                :key="item.title"
                class="min-w-0 flex-1"
            >
                <Link
                    :href="item.href"
                    :aria-current="isActive(item) ? 'page' : undefined"
                    :class="[
                        'grid min-h-14 place-content-center justify-items-center gap-1 rounded-lg px-1 text-[0.6875rem] leading-tight font-medium focus-visible:ring-2 focus-visible:ring-ring',
                        isActive(item)
                            ? 'bg-accent text-primary'
                            : 'text-muted-foreground hover:bg-accent/55',
                    ]"
                >
                    <component
                        :is="item.icon"
                        class="size-5 opacity-80"
                        aria-hidden="true"
                    />
                    <span>{{ item.title }}</span>
                </Link>
            </li>
            <li class="min-w-0 flex-1">
                <Sheet v-model:open="open">
                    <SheetTrigger as-child>
                        <button
                            type="button"
                            :class="[
                                'grid min-h-14 w-full place-content-center justify-items-center gap-1 rounded-lg text-[0.6875rem] font-medium focus-visible:ring-2 focus-visible:ring-ring',
                                secondaryItems.some(isActive)
                                    ? 'bg-accent text-primary'
                                    : 'text-muted-foreground hover:bg-accent/55',
                            ]"
                        >
                            <Ellipsis
                                class="size-5 opacity-80"
                                aria-hidden="true"
                            />
                            Más
                        </button>
                    </SheetTrigger>
                    <SheetContent
                        side="bottom"
                        class="max-h-[85svh] gap-0 overflow-y-auto rounded-t-xl pb-[env(safe-area-inset-bottom)]"
                    >
                        <SheetHeader>
                            <SheetTitle>Más opciones</SheetTitle>
                            <SheetDescription>{{
                                page.props.auth.user.name
                            }}</SheetDescription>
                        </SheetHeader>
                        <nav
                            aria-label="Opciones de cuenta"
                            class="grid gap-1 px-4 pb-4"
                        >
                            <Link
                                v-for="item in secondaryItems"
                                :key="item.title"
                                :href="item.href"
                                class="flex min-h-12 items-center gap-3 rounded-md px-3 text-sm hover:bg-accent"
                                :aria-current="
                                    isActive(item) ? 'page' : undefined
                                "
                                @click="open = false"
                            >
                                <component
                                    :is="item.icon"
                                    class="size-5 opacity-80"
                                    aria-hidden="true"
                                />
                                {{ item.title }}
                            </Link>
                            <Link
                                :href="logout()"
                                as="button"
                                type="button"
                                class="flex min-h-12 items-center gap-3 rounded-md px-3 text-sm hover:bg-accent"
                                @click="
                                    open = false;
                                    router.flushAll();
                                "
                            >
                                <LogOut
                                    class="size-5 opacity-80"
                                    aria-hidden="true"
                                />
                                Cerrar sesión
                            </Link>
                        </nav>
                    </SheetContent>
                </Sheet>
            </li>
        </ul>
    </nav>
</template>
