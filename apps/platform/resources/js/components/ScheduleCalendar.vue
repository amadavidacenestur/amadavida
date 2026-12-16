<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';

const props = defineProps<{
    today: string;
    markers?: Record<string, number>;
    markerLabel?: string;
    showCapacity?: boolean;
    exceptionDates?: string[];
    appointmentDates?: string[];
    blockDates?: string[];
    browseOnly?: boolean;
    minDate?: string;
    maxDate?: string;
}>();
const emit = defineEmits<{ select: [date: string] }>();
const selected = defineModel<string>({ required: true });
const month = defineModel<string>('month', { required: true });
const weekdays = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
const loadLevels = [
    { label: '1 a 3', dots: 1, color: 'bg-emerald-600' },
    { label: '4 a 6', dots: 2, color: 'bg-amber-600' },
    { label: '7 o más', dots: 3, color: 'bg-rose-600' },
] as const;

function loadLevel(count: number) {
    return loadLevels[count >= 7 ? 2 : count >= 4 ? 1 : 0];
}

const appointments = computed(() => new Set(props.appointmentDates));
const blocks = computed(() => new Set(props.blockDates));
const exceptions = computed(() => new Set(props.exceptionDates));

function describeDay(date: string) {
    const count = props.markers?.[date] ?? 0;

    return [
        dayLabel.format(new Date(date + 'T00:00:00Z')),
        props.markers
            ? props.showCapacity && props.markerLabel
                ? `${count} ${props.markerLabel}`
                : count
                  ? (props.markerLabel ?? 'Con horarios disponibles')
                  : 'Sin horarios indicados'
            : null,
        appointments.value.has(date) ? 'Con citas' : null,
        blocks.value.has(date) ? 'Con bloqueo personal' : null,
        exceptions.value.has(date) ? 'Excepción de disponibilidad' : null,
    ]
        .filter(Boolean)
        .join(', ');
}

const monthLabel = new Intl.DateTimeFormat('es-EC', {
    month: 'long',
    year: 'numeric',
    timeZone: 'UTC',
});
const dayLabel = new Intl.DateTimeFormat('es-EC', {
    dateStyle: 'full',
    timeZone: 'UTC',
});
const monthStart = computed(() => new Date(`${month.value}-01T00:00:00Z`));
const cells = computed(() => {
    const first = monthStart.value;
    const days = new Date(
        Date.UTC(first.getUTCFullYear(), first.getUTCMonth() + 1, 0),
    ).getUTCDate();
    return [
        ...Array.from({ length: (first.getUTCDay() + 6) % 7 }, () => null),
        ...Array.from(
            { length: days },
            (_, index) =>
                `${month.value}-${String(index + 1).padStart(2, '0')}`,
        ),
    ];
});

const minimumMonth = computed(() => props.minDate?.slice(0, 7));

function changeMonth(offset: number) {
    const date = monthStart.value;
    const nextMonth = new Date(
        Date.UTC(date.getUTCFullYear(), date.getUTCMonth() + offset, 1),
    )
        .toISOString()
        .slice(0, 7);
    if (minimumMonth.value && nextMonth < minimumMonth.value) return;
    if (props.maxDate && nextMonth > props.maxDate.slice(0, 7)) return;
    month.value = nextMonth;
    if (!props.browseOnly) {
        selected.value =
            props.minDate && nextMonth === minimumMonth.value
                ? props.minDate
                : nextMonth + '-01';
    }
}

function showToday() {
    const date =
        props.minDate && props.today < props.minDate
            ? props.minDate
            : props.today;
    month.value = date.slice(0, 7);
    if (!props.browseOnly) selected.value = date;
}

function selectDate(date: string) {
    if (
        (props.minDate && date < props.minDate) ||
        (props.maxDate && date > props.maxDate)
    )
        return;
    selected.value = date;
    emit('select', date);
}
</script>

<template>
    <div class="grid gap-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 aria-live="polite" class="font-medium capitalize">
                {{ monthLabel.format(monthStart) }}
            </h3>
            <div class="flex items-center gap-1">
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    @click="showToday"
                    >Hoy</Button
                >
                <Button
                    type="button"
                    size="icon"
                    variant="ghost"
                    aria-label="Mes anterior"
                    :disabled="Boolean(minimumMonth && month <= minimumMonth)"
                    @click="changeMonth(-1)"
                >
                    <ChevronLeft aria-hidden="true" />
                </Button>
                <Button
                    type="button"
                    size="icon"
                    variant="ghost"
                    aria-label="Mes siguiente"
                    :disabled="Boolean(maxDate && month >= maxDate.slice(0, 7))"
                    @click="changeMonth(1)"
                >
                    <ChevronRight aria-hidden="true" />
                </Button>
            </div>
        </div>
        <div class="grid grid-cols-7 gap-1 text-center">
            <span
                v-for="weekday in weekdays"
                :key="weekday"
                class="py-1 text-xs text-muted-foreground"
            >
                {{ weekday }}
            </span>
            <template v-for="(date, index) in cells" :key="date ?? index">
                <span
                    v-if="!date || (minDate && date < minDate)"
                    aria-hidden="true"
                />
                <Button
                    v-else
                    type="button"
                    variant="ghost"
                    :class="[
                        'flex h-11 min-w-0 flex-col gap-0 px-0',
                        selected === date
                            ? 'bg-accent ring-1 ring-primary ring-inset'
                            : '',
                    ]"
                    :disabled="Boolean(maxDate && date > maxDate)"
                    :aria-pressed="selected === date"
                    :aria-current="date === today ? 'date' : undefined"
                    :aria-label="describeDay(date)"
                    @click="selectDate(date)"
                >
                    {{ Number(date.slice(-2)) }}
                    <span
                        class="flex h-2 items-center gap-0.5"
                        aria-hidden="true"
                    >
                        <template v-if="showCapacity && markers?.[date]">
                            <span
                                v-for="dot in loadLevel(markers[date]).dots"
                                :key="dot"
                                :class="[
                                    'size-1.5 rounded-full',
                                    loadLevel(markers[date]).color,
                                ]"
                            />
                        </template>
                        <span
                            v-else-if="markers?.[date]"
                            class="size-1.5 rounded-full bg-primary"
                        />
                        <span
                            v-if="appointments.has(date)"
                            class="size-1.5 rounded-full bg-rose-600"
                        />
                        <span
                            v-if="blocks.has(date)"
                            class="h-1.5 w-2 rounded-sm bg-violet-600"
                        />
                        <span
                            v-if="exceptions.has(date)"
                            class="size-1.5 rotate-45 border border-primary"
                        />
                    </span>
                </Button>
            </template>
        </div>
        <ul
            class="flex flex-wrap gap-x-4 gap-y-2 text-xs text-muted-foreground"
            v-if="markers || exceptionDates || blockDates"
            aria-label="Indicadores del calendario"
        >
            <li
                v-for="level in showCapacity ? loadLevels : []"
                :key="level.label"
                class="flex items-center gap-1.5"
            >
                <span class="flex gap-0.5" aria-hidden="true">
                    <span
                        v-for="dot in level.dots"
                        :key="dot"
                        :class="['size-1.5 rounded-full', level.color]"
                    />
                </span>
                {{ level.label }}
            </li>
            <li v-if="blocks.size" class="flex items-center gap-1.5">
                <span
                    class="h-1.5 w-2 rounded-sm bg-violet-600"
                    aria-hidden="true"
                />
                Bloqueo personal
            </li>
            <li
                v-if="markers && !showCapacity"
                class="flex items-center gap-1.5"
            >
                <span
                    class="size-1.5 rounded-full bg-primary"
                    aria-hidden="true"
                />
                {{ markerLabel ?? 'Con horarios disponibles' }}
            </li>
            <li v-if="exceptionDates" class="flex items-center gap-1.5">
                <span
                    class="size-1.5 rotate-45 border border-primary"
                    aria-hidden="true"
                />
                Excepción
            </li>
            <li v-if="appointmentDates" class="flex items-center gap-1.5">
                <span
                    class="size-1.5 rounded-full bg-rose-600"
                    aria-hidden="true"
                />
                Con citas
            </li>
        </ul>
    </div>
</template>
