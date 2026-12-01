<script setup lang="ts">
import { CalendarDays } from '@lucide/vue';
import { useMediaQuery } from '@vueuse/core';
import { computed, ref } from 'vue';
import ScheduleCalendar from '@/components/ScheduleCalendar.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { SheetContent } from '@/components/ui/sheet';

defineProps<{ label: string }>();
const value = defineModel<string>({ required: true });
const open = ref(false);
const isMobile = useMediaQuery('(width < 48rem)');
const today = ref('');
const selected = ref('');
const month = ref('');
const dateLabel = new Intl.DateTimeFormat('es-EC', {
    dateStyle: 'long',
    timeZone: 'UTC',
});
const formattedDate = computed(() =>
    value.value ? dateLabel.format(new Date(value.value + 'T00:00:00Z')) : '',
);

function changeOpen(nextOpen: boolean) {
    if (nextOpen) {
        today.value = new Intl.DateTimeFormat('sv-SE', {
            timeZone: 'America/Guayaquil',
        }).format(new Date());
        selected.value = value.value;
        month.value = (value.value || today.value).slice(0, 7);
    }

    open.value = nextOpen;
}

function apply(date: string) {
    value.value = date;
    open.value = false;
}
</script>

<template>
    <Dialog :open="open" @update:open="changeOpen">
        <DialogTrigger as-child>
            <Button
                type="button"
                variant="outline"
                class="min-h-11 w-full justify-start md:min-h-9 md:w-auto"
            >
                <CalendarDays aria-hidden="true" />
                {{
                    formattedDate
                        ? `${label} · ${formattedDate}`
                        : `${label} · Todas`
                }}
            </Button>
        </DialogTrigger>
        <component
            :is="isMobile ? SheetContent : DialogContent"
            v-bind="isMobile ? { side: 'bottom' } : { showCloseButton: false }"
            :class="
                isMobile
                    ? 'max-h-[85svh] overflow-y-auto rounded-t-xl p-4 pb-[max(1rem,env(safe-area-inset-bottom))]'
                    : 'max-h-[calc(100dvh-2rem)] overflow-y-auto p-6 sm:max-w-sm'
            "
        >
            <DialogTitle>Filtrar por fecha</DialogTitle>
            <DialogDescription
                >Selecciona un día en el calendario.</DialogDescription
            >
            <ScheduleCalendar
                v-if="month"
                v-model="selected"
                v-model:month="month"
                :today="today"
                browse-only
                @select="apply"
            />
            <div class="grid gap-2">
                <Button
                    v-if="value"
                    type="button"
                    variant="outline"
                    class="min-h-11 w-full"
                    @click="apply('')"
                >
                    Quitar fecha
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    class="min-h-11 w-full"
                    @click="changeOpen(false)"
                >
                    Cerrar
                </Button>
            </div>
        </component>
    </Dialog>
</template>
