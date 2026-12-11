<script setup lang="ts">
import { CalendarDays } from '@lucide/vue';
import { parseDate, type DateValue } from '@internationalized/date';
import { useMobileViewport } from '@/composables/useMobileViewport';
import { computed, ref, type HTMLAttributes } from 'vue';
import { Calendar } from '@/components/ui/calendar';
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
import { todayInQuito } from '@/lib/localDate';

const props = withDefaults(
    defineProps<{
        label: string;
        placeholder?: string;
        title?: string;
        triggerClass?: HTMLAttributes['class'];
        disableFuture?: boolean;
        triggerId?: string;
        showLabel?: boolean;
        jumpToMonth?: boolean;
    }>(),
    {
        placeholder: 'Todas',
        title: 'Filtrar por fecha',
        showLabel: true,
    },
);
const value = defineModel<string>({ required: true });
const open = ref(false);
const isMobile = useMobileViewport();
const today = ref('');
const selected = ref('');
const month = ref('');
const calendarValue = computed(() =>
    selected.value ? parseDate(selected.value) : undefined,
);
const calendarMax = computed(() =>
    props.disableFuture && today.value ? parseDate(today.value) : undefined,
);
function selectCalendarDate(date: DateValue | DateValue[] | undefined) {
    if (date && !Array.isArray(date)) apply(date.toString());
}

const dateLabel = new Intl.DateTimeFormat('es-EC', {
    dateStyle: 'long',
    timeZone: 'UTC',
});
const formattedDate = computed(() =>
    value.value ? dateLabel.format(new Date(value.value + 'T00:00:00Z')) : '',
);

function changeOpen(nextOpen: boolean) {
    if (nextOpen) {
        today.value = todayInQuito();
        selected.value =
            props.disableFuture && value.value > today.value ? '' : value.value;
        month.value = (selected.value || today.value).slice(0, 7);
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
                :id="triggerId"
                type="button"
                variant="outline"
                :class="[
                    'min-h-11 w-full justify-start md:min-h-9 md:w-auto',
                    triggerClass,
                ]"
            >
                <CalendarDays aria-hidden="true" />
                {{ showLabel ? `${label} · ` : ''
                }}{{ formattedDate || placeholder }}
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
            <DialogTitle>{{ title }}</DialogTitle>
            <DialogDescription
                >Selecciona un día en el calendario.</DialogDescription
            >
            <Calendar
                v-if="jumpToMonth && month"
                :model-value="calendarValue"
                :default-placeholder="parseDate(selected || today)"
                layout="month-and-year"
                disable-days-outside-current-view
                :max-value="calendarMax"
                :week-starts-on="1"
                locale="es-EC"
                :calendar-label="label"
                class="w-full p-0"
                @update:model-value="selectCalendarDate"
            />
            <ScheduleCalendar
                v-else-if="month"
                v-model="selected"
                v-model:month="month"
                :today="today"
                :max-date="disableFuture ? today : undefined"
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
