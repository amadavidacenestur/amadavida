<script setup lang="ts">
import { Head, Link, router, setLayoutProps, useForm } from '@inertiajs/vue3';
import { Copy, Lock, Plus, X } from '@lucide/vue';
import { computed, ref, watch, watchEffect } from 'vue';
import AvailabilityTimeSelect from '@/components/AvailabilityTimeSelect.vue';
import AppointmentStatusIcon from '@/components/AppointmentStatusIcon.vue';
import ManagementConfirmation from '@/components/ManagementConfirmation.vue';
import { useManagementConfirmation } from '@/composables/useManagementConfirmation';
import MobileTableRow from '@/components/MobileTableRow.vue';
import InputError from '@/components/InputError.vue';
import ScheduleCalendar from '@/components/ScheduleCalendar.vue';
import { Button } from '@/components/ui/button';
import { platformCalendarRevision } from '@/composables/usePlatformUpdates';
import { useMobileViewport } from '@/composables/useMobileViewport';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    availability,
    calendar,
    calendarAppointments,
    calendarBlocks,
    destroyCalendarBlock,
    storeCalendarBlock,
    showInternalAppointment,
    updateAvailability,
} from '@/routes/agenda';
import {
    professionalAppointmentStatus,
    type AppointmentEntry,
} from '@/types/appointments';

type TimeRange = { start: string; end: string };
type ScheduleSettings = {
    starts_on: string | null;
    ends_on: string | null;
    buffer_minutes: number | null;
    daily_limit: number | null;
    exceptions: { date: string; ranges: TimeRange[] }[];
};
type Schedule = {
    duration_minutes: number;
    days: TimeRange[][];
    settings: ScheduleSettings;
};

function copySettings(settings: ScheduleSettings): ScheduleSettings {
    return {
        ...settings,
        exceptions: settings.exceptions.map(({ date, ranges }) => ({
            date,
            ranges: copyRanges(ranges),
        })),
    };
}

const optionalLimits = [
    {
        key: 'buffer_minutes',
        label: 'Pausa entre sesiones',
        unit: 'minutos',
        minimum: 1,
        defaultValue: 15,
    },
    {
        key: 'daily_limit',
        label: 'Máximo de reservas por día',
        unit: 'reservas',
        minimum: 1,
        defaultValue: 4,
    },
] as const;

const props = defineProps<{
    schedule: Schedule;
    configuring: boolean;
    selectedDate?: string | null;
}>();
const settingsLink = {
    title: 'Configurar disponibilidad',
    href: availability(),
};
watchEffect(() => {
    const breadcrumbs = [{ title: 'Agenda', href: calendar() }];
    if (props.configuring) breadcrumbs.push(settingsLink);

    setLayoutProps({
        breadcrumbs,
        settingsLink: props.configuring ? null : settingsLink,
        headerDescription: 'Hora de Quito (UTC−5)',
    });
});

const week = [
    'Lunes',
    'Martes',
    'Miércoles',
    'Jueves',
    'Viernes',
    'Sábado',
    'Domingo',
];
const durations = [15, 30, 45, 50, 60, 90, 120];
const copyRanges = (ranges: TimeRange[]) =>
    ranges.map((range) => ({ ...range }));
const form = useForm({
    duration_minutes: props.schedule.duration_minutes,
    days: props.schedule.days.map(copyRanges),
    settings: copySettings(props.schedule.settings),
});
const limitedDates = ref(form.settings.starts_on !== null);

function toggleDates(enabled: boolean) {
    limitedDates.value = enabled;
    form.settings.starts_on = enabled ? '' : null;
    form.settings.ends_on = enabled ? '' : null;
}

const customDuration = ref(!durations.includes(form.duration_minutes));

function addRange(day: number) {
    const ranges = form.days[day];
    ranges.push(
        ranges.length
            ? { start: '', end: '' }
            : { start: '09:00', end: '17:00' },
    );
}

function toggleDay(day: number, enabled: boolean) {
    form.clearErrors();
    if (enabled) {
        addRange(day);
    } else {
        form.days[day] = [];
    }
}

function removeRange(day: number, index: number) {
    form.days[day].splice(index, 1);
    form.clearErrors();
}

function copyToActiveDays(day: number) {
    form.days.forEach((ranges, index) => {
        if (index !== day && ranges.length) {
            form.days[index] = copyRanges(form.days[day]);
        }
    });
    form.clearErrors();
}

function minutes(time: string) {
    const [hours, minutes] = time.split(':').map(Number);
    return hours * 60 + minutes;
}

const hour = 3_600_000;
const now = Date.now();
const earliest = now + 48 * hour;
const quitoDate = new Intl.DateTimeFormat('sv-SE', {
    timeZone: 'America/Guayaquil',
});
const today = quitoDate.format(now);
const selectedDate = ref(props.selectedDate ?? today);
const previewMonth = ref(selectedDate.value.slice(0, 7));
type CalendarBlock = {
    id: number;
    title: string;
    starts_at: string;
    ends_at: string;
};
const appointments = ref<AppointmentEntry[]>([]);
const blocks = ref<CalendarBlock[]>([]);
const calendarUnavailable = ref(false);
const calendarRevision = ref(0);
const blockOpen = ref(false);
const isMobile = useMobileViewport();
const blockForm = useForm({ title: '', date: '', start: '', end: '' });
const removingBlock = ref<number | null>(null);
const {
    action,
    validating,
    error: confirmationError,
    review,
    confirm,
    cancel,
} = useManagementConfirmation();

function reviewBlock() {
    blockForm.date = selectedDate.value;
    void review(
        {
            title: 'Confirmar bloqueo',
            description:
                'La franja dejará de estar disponible para citas y reservas.',
            apply: saveBlock,
        },
        {
            url: storeCalendarBlock.url(),
            method: 'post',
            data: () => ({ ...blockForm.data(), date: selectedDate.value }),
            setErrors: (errors) => blockForm.clearErrors().setError(errors),
        },
    );
}

function saveBlock() {
    blockForm.date = selectedDate.value;
    blockForm.post(storeCalendarBlock.url(), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            blockOpen.value = false;
            blockForm.reset();
            calendarRevision.value++;
        },
    });
}

function reviewRemoveBlock(id: number) {
    void review({
        title: 'Eliminar bloqueo',
        description:
            'El horario volverá a estar disponible si coincide con tus franjas de atención.',
        apply: () => removeBlock(id),
    });
}

function removeBlock(id: number) {
    removingBlock.value = id;
    router.delete(destroyCalendarBlock.url(id), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            calendarRevision.value++;
        },
        onFinish: () => {
            removingBlock.value = null;
        },
    });
}

watch(
    [
        previewMonth,
        () => props.configuring,
        calendarRevision,
        platformCalendarRevision,
    ],
    async (
        [month, configuring],
        [previousMonth, previousConfiguring],
        onCleanup,
    ) => {
        if (month !== previousMonth || configuring !== previousConfiguring) {
            appointments.value = [];
            blocks.value = [];
        }
        calendarUnavailable.value = false;
        if (configuring || typeof window === 'undefined') return;

        const request = new AbortController();
        onCleanup(() => request.abort());
        try {
            const responses = await Promise.all([
                fetch(calendarAppointments.url({ query: { month } }), {
                    signal: request.signal,
                    headers: { Accept: 'application/json' },
                }),
                fetch(calendarBlocks.url({ query: { month } }), {
                    signal: request.signal,
                    headers: { Accept: 'application/json' },
                }),
            ]);
            if (responses.some((response) => !response.ok))
                throw new Error('Could not load calendar');
            const [entries, calendarBlocksForMonth] = await Promise.all(
                responses.map((response) => response.json()),
            );
            if (!request.signal.aborted) {
                appointments.value = entries;
                blocks.value = calendarBlocksForMonth;
            }
        } catch {
            if (!request.signal.aborted) calendarUnavailable.value = true;
        }
    },
    { immediate: true },
);

const dayBlocks = computed(() =>
    blocks.value.filter(
        (block) => block.starts_at.slice(0, 10) === selectedDate.value,
    ),
);
const blockDates = computed(() =>
    blocks.value.map((block) => block.starts_at.slice(0, 10)),
);

const dayAppointments = computed(() =>
    appointments.value.filter(
        (appointment) =>
            appointment.starts_at < `${selectedDate.value}T24:00` &&
            appointment.ends_at > `${selectedDate.value}T00:00`,
    ),
);
const appointmentDates = computed(() => [
    ...new Set(appointments.value.map((entry) => entry.starts_at.slice(0, 10))),
]);
const selectedDateLabel = computed(() =>
    new Intl.DateTimeFormat('es-EC', {
        dateStyle: 'full',
        timeZone: 'UTC',
    }).format(new Date(selectedDate.value + 'T00:00:00Z')),
);

const shortDate = new Intl.DateTimeFormat('es-EC', {
    dateStyle: 'medium',
    timeZone: 'UTC',
});
const windowStart = computed(() => {
    const earliestDate = quitoDate.format(earliest);
    const configuredStart = form.settings.starts_on;

    return configuredStart && configuredStart > earliestDate
        ? configuredStart
        : earliestDate;
});
const windowEnd = computed(() => form.settings.ends_on);
const exceptionDates = computed(() =>
    form.settings.exceptions
        .filter((exception) => exception.date)
        .map((exception) => exception.date),
);
const selectedException = computed(() =>
    form.settings.exceptions.find(({ date }) => date === selectedDate.value),
);

function describeDate(date: string) {
    return shortDate.format(new Date(date + 'T00:00:00Z'));
}

function configuredSessions(ranges: TimeRange[]) {
    const duration = Number(form.duration_minutes);
    const buffer = Number(form.settings.buffer_minutes ?? 0);
    if (
        !Number.isInteger(duration) ||
        duration < 1 ||
        duration > 1439 ||
        buffer < 0
    ) {
        return [];
    }

    const sessions: { start: number; end: number }[] = [];
    let nextStart = 0;
    for (const range of [...ranges].sort((first, second) =>
        first.start.localeCompare(second.start),
    )) {
        if (!range.start || !range.end) continue;

        const end = minutes(range.end);
        for (
            let start = Math.max(nextStart, minutes(range.start));
            start + duration <= end;
            start = nextStart
        ) {
            sessions.push({ start, end: start + duration });
            nextStart = start + duration + buffer;
        }
    }
    return sessions;
}

function sessionCount(ranges: TimeRange[]) {
    const count = configuredSessions(ranges).length;
    return Math.min(count, Number(form.settings.daily_limit ?? count));
}

function calendarSessions(date: string) {
    const { daily_limit, exceptions } = form.settings;
    const weekday = (new Date(date + 'T00:00:00Z').getUTCDay() + 6) % 7;
    const ranges =
        exceptions.find((exception) => exception.date === date)?.ranges ??
        form.days[weekday];
    const configured = configuredSessions(ranges);
    if (!props.configuring) return configured;

    if (
        date < windowStart.value ||
        (windowEnd.value && date > windowEnd.value)
    ) {
        return [];
    }

    const midnight = Date.parse(date + 'T00:00:00-05:00');
    const sessions = configured.filter(({ start }) => {
        const startsAt = midnight + start * 60_000;
        return startsAt >= earliest;
    });

    return sessions.slice(0, daily_limit ?? sessions.length);
}

function formatTime(minutes: number) {
    const hours = String(Math.floor(minutes / 60)).padStart(2, '0');
    return `${hours}:${String(minutes % 60).padStart(2, '0')}`;
}

const previewMarkers = computed(() => {
    const [year, month] = previewMonth.value.split('-').map(Number);
    const days = new Date(Date.UTC(year, month, 0)).getUTCDate();

    return Object.fromEntries(
        Array.from({ length: days }, (_, index) => {
            const date = `${previewMonth.value}-${String(index + 1).padStart(2, '0')}`;
            return [date, calendarSessions(date).length];
        }),
    );
});
const dayEntries = computed(() => {
    const date = selectedDate.value;
    const sessions = calendarSessions(date)
        .map(({ start, end }) => ({
            start: `${date}T${formatTime(start)}`,
            end: `${date}T${formatTime(end)}`,
        }))
        .filter(
            ({ start, end }) =>
                ![...dayAppointments.value, ...dayBlocks.value].some(
                    (entry) => entry.starts_at < end && entry.ends_at > start,
                ),
        )
        .map(({ start, end }) => ({
            key: start,
            start,
            end,
            href: null,
            blockId: null,
            status: null,
            subtitle: undefined,
            label: props.configuring
                ? 'Disponible para reservar'
                : 'Horario de atención',
        }));
    return [
        ...sessions,
        ...dayBlocks.value.map((entry) => ({
            key: `block-${entry.id}`,
            start: entry.starts_at,
            end: entry.ends_at,
            href: null,
            blockId: entry.id,
            status: null,
            subtitle: undefined,
            label: entry.title,
        })),
        ...dayAppointments.value.map((entry) => ({
            key: String(entry.id),
            start: entry.starts_at,
            end: entry.ends_at,
            href: showInternalAppointment.url(entry.id, {
                query: { from: 'calendar' },
            }),
            blockId: null,
            status: entry.status,
            subtitle: entry.is_initial_interview
                ? 'Entrevista inicial'
                : undefined,
            label: entry.name,
        })),
    ].sort((first, second) => first.start.localeCompare(second.start));
});

function dayTime(timestamp: string) {
    const [date, time] = timestamp.split('T');
    return date === selectedDate.value ? time : `${describeDate(date)} ${time}`;
}

function reviewSchedule() {
    if (!props.configuring) return;
    void review(
        {
            title: 'Guardar disponibilidad',
            description:
                'Se actualizarán los horarios disponibles. Las citas existentes conservarán su horario.',
            apply: save,
        },
        {
            url: updateAvailability.url(),
            method: 'put',
            data: () => form.data(),
            setErrors: (errors) => form.clearErrors().setError(errors),
        },
    );
}

function save() {
    form.put(updateAvailability.url(), {
        preserveScroll: true,
        onSuccess: (page) => {
            const schedule = page.props.schedule as Schedule;
            form.defaults({
                duration_minutes: schedule.duration_minutes,
                days: schedule.days.map(copyRanges),
                settings: copySettings(schedule.settings),
            }).reset();
        },
    });
}
</script>

<template>
    <section
        class="mx-auto grid w-full max-w-5xl gap-6 p-4 sm:p-6"
        :class="{ 'max-md:pb-20 lg:flex lg:flex-1 lg:flex-col': !configuring }"
    >
        <Head :title="configuring ? 'Configurar disponibilidad' : 'Agenda'" />
        <form
            novalidate
            :class="{ 'lg:flex lg:flex-1 lg:flex-col': !configuring }"
            @submit.prevent="reviewSchedule"
        >
            <fieldset
                :disabled="form.processing"
                class="grid min-w-0 gap-5"
                :class="{ 'lg:flex-1': !configuring }"
            >
                <template v-if="configuring">
                    <section class="grid gap-4 border-b pb-6">
                        <header class="grid gap-1">
                            <h2 class="text-base font-semibold">
                                Duración de la sesión
                            </h2>
                        </header>
                        <div class="grid gap-3">
                            <div class="flex flex-wrap items-start gap-3">
                                <Select
                                    :model-value="
                                        customDuration
                                            ? 'custom'
                                            : String(form.duration_minutes)
                                    "
                                    @update:model-value="
                                        (value) => {
                                            customDuration = value === 'custom';
                                            if (value && !customDuration)
                                                form.duration_minutes =
                                                    Number(value);
                                        }
                                    "
                                >
                                    <SelectTrigger
                                        class="w-44"
                                        aria-label="Duración de la sesión"
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="duration in durations"
                                            :key="duration"
                                            :value="String(duration)"
                                        >
                                            {{ duration }} min
                                        </SelectItem>
                                        <SelectItem value="custom"
                                            >Personalizada</SelectItem
                                        >
                                    </SelectContent>
                                </Select>
                                <Input
                                    v-if="customDuration"
                                    v-model="form.duration_minutes"
                                    type="number"
                                    min="1"
                                    max="1439"
                                    required
                                    class="w-40"
                                    aria-label="Duración en minutos"
                                    placeholder="Minutos"
                                />
                            </div>
                            <InputError
                                :message="form.errors.duration_minutes"
                            />
                        </div>
                    </section>

                    <section class="grid gap-4 border-b pb-6">
                        <header class="grid gap-1">
                            <h2 class="text-base font-semibold">
                                Disponibilidad semanal
                            </h2>
                            <p class="text-sm text-muted-foreground">
                                Activa los días de atención y agrega una franja
                                por cada bloque de trabajo.
                            </p>
                        </header>
                        <div>
                            <div
                                v-for="(day, dayIndex) in week"
                                :key="day"
                                class="grid gap-3 border-b py-4 first:pt-0 last:border-b-0 last:pb-0 sm:grid-cols-[8.5rem_1fr]"
                            >
                                <div
                                    class="flex items-center gap-2 self-start sm:min-h-9"
                                >
                                    <Checkbox
                                        :id="`day-${dayIndex}`"
                                        :model-value="
                                            form.days[dayIndex].length > 0
                                        "
                                        @update:model-value="
                                            toggleDay(dayIndex, $event === true)
                                        "
                                    />
                                    <Label :for="`day-${dayIndex}`">{{
                                        day
                                    }}</Label>
                                </div>
                                <p
                                    v-if="!form.days[dayIndex].length"
                                    class="self-center text-sm text-muted-foreground"
                                >
                                    Sin atención
                                </p>
                                <div v-else class="grid gap-3">
                                    <div
                                        v-for="(range, rangeIndex) in form.days[
                                            dayIndex
                                        ]"
                                        :key="rangeIndex"
                                        class="grid gap-1"
                                    >
                                        <div
                                            class="flex flex-wrap items-center gap-2"
                                        >
                                            <AvailabilityTimeSelect
                                                v-model="range.start"
                                                :aria-label="`${day}, inicio de la franja ${rangeIndex + 1}`"
                                                :aria-invalid="
                                                    Boolean(
                                                        form.errors[
                                                            `days.${dayIndex}.${rangeIndex}.start`
                                                        ],
                                                    )
                                                "
                                            />
                                            <span
                                                aria-hidden="true"
                                                class="text-sm text-muted-foreground"
                                                >a</span
                                            >
                                            <AvailabilityTimeSelect
                                                v-model="range.end"
                                                :aria-label="`${day}, fin de la franja ${rangeIndex + 1}`"
                                                :aria-invalid="
                                                    Boolean(
                                                        form.errors[
                                                            `days.${dayIndex}.${rangeIndex}.end`
                                                        ],
                                                    )
                                                "
                                            />
                                            <Button
                                                type="button"
                                                size="icon"
                                                variant="ghost"
                                                :aria-label="`Quitar franja ${rangeIndex + 1} del ${day.toLowerCase()}`"
                                                @click="
                                                    removeRange(
                                                        dayIndex,
                                                        rangeIndex,
                                                    )
                                                "
                                            >
                                                <X
                                                    aria-hidden="true"
                                                    class="size-4"
                                                />
                                            </Button>
                                        </div>
                                        <InputError
                                            :message="
                                                form.errors[
                                                    `days.${dayIndex}.${rangeIndex}.start`
                                                ]
                                            "
                                        />
                                        <InputError
                                            :message="
                                                form.errors[
                                                    `days.${dayIndex}.${rangeIndex}.end`
                                                ]
                                            "
                                        />
                                    </div>
                                    <div
                                        class="flex flex-wrap items-center gap-2"
                                    >
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            @click="addRange(dayIndex)"
                                        >
                                            <Plus aria-hidden="true" /> Agregar
                                            franja
                                        </Button>
                                        <Button
                                            v-if="
                                                form.days.filter(
                                                    (ranges) => ranges.length,
                                                ).length > 1
                                            "
                                            type="button"
                                            size="sm"
                                            variant="ghost"
                                            @click="copyToActiveDays(dayIndex)"
                                        >
                                            <Copy aria-hidden="true" /> Copiar a
                                            otros días activos
                                        </Button>
                                        <span
                                            class="text-xs text-muted-foreground"
                                        >
                                            {{
                                                sessionCount(
                                                    form.days[dayIndex],
                                                )
                                            }}
                                            sesiones posibles
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <InputError :message="form.errors.days" />
                        </div>
                    </section>
                    <section class="grid gap-4 border-b pb-6">
                        <header class="grid gap-1">
                            <h2 class="text-base font-semibold">
                                Vigencia y reservas
                            </h2>
                            <p class="text-sm text-muted-foreground">
                                Las reservas de clientes requieren al menos 48
                                horas de anticipación.
                            </p>
                        </header>
                        <div class="grid gap-5">
                            <div class="grid gap-3">
                                <div class="flex items-center gap-2">
                                    <Checkbox
                                        id="limit-dates"
                                        :model-value="limitedDates"
                                        @update:model-value="
                                            toggleDates($event === true)
                                        "
                                    />
                                    <Label for="limit-dates"
                                        >Limitar a un intervalo de fechas</Label
                                    >
                                </div>
                                <div
                                    v-if="limitedDates"
                                    class="flex flex-wrap gap-3"
                                >
                                    <div class="grid gap-2">
                                        <Label for="schedule-start"
                                            >Desde</Label
                                        >
                                        <Input
                                            id="schedule-start"
                                            :model-value="
                                                form.settings.starts_on ?? ''
                                            "
                                            @update:model-value="
                                                form.settings.starts_on =
                                                    String($event)
                                            "
                                            type="date"
                                            required
                                        />
                                        <InputError
                                            :message="
                                                form.errors[
                                                    'settings.starts_on'
                                                ]
                                            "
                                        />
                                    </div>
                                    <div class="grid gap-2">
                                        <Label for="schedule-end">Hasta</Label>
                                        <Input
                                            id="schedule-end"
                                            :model-value="
                                                form.settings.ends_on ?? ''
                                            "
                                            @update:model-value="
                                                form.settings.ends_on =
                                                    String($event)
                                            "
                                            type="date"
                                            required
                                        />
                                        <InputError
                                            :message="
                                                form.errors['settings.ends_on']
                                            "
                                        />
                                    </div>
                                </div>
                            </div>
                            <div
                                v-for="limit in optionalLimits"
                                :key="limit.key"
                                class="grid gap-2"
                            >
                                <div class="flex items-center gap-2">
                                    <Checkbox
                                        :id="`enable-${limit.key}`"
                                        :model-value="
                                            form.settings[limit.key] !== null
                                        "
                                        @update:model-value="
                                            form.settings[limit.key] =
                                                $event === true
                                                    ? limit.defaultValue
                                                    : null
                                        "
                                    />
                                    <Label :for="`enable-${limit.key}`">{{
                                        limit.label
                                    }}</Label>
                                </div>
                                <div
                                    v-if="form.settings[limit.key] !== null"
                                    class="flex items-center gap-2"
                                >
                                    <Input
                                        :model-value="
                                            form.settings[limit.key] ?? ''
                                        "
                                        @update:model-value="
                                            form.settings[limit.key] =
                                                Number($event)
                                        "
                                        type="number"
                                        :min="limit.minimum"
                                        :max="
                                            limit.key === 'buffer_minutes'
                                                ? 1439
                                                : undefined
                                        "
                                        :aria-label="limit.label"
                                        required
                                        class="w-28"
                                    />
                                    <span
                                        class="text-sm text-muted-foreground"
                                        >{{ limit.unit }}</span
                                    >
                                </div>
                                <InputError
                                    :message="
                                        form.errors[`settings.${limit.key}`]
                                    "
                                />
                            </div>
                        </div>
                    </section>

                    <section class="grid gap-4 border-b pb-6">
                        <header class="grid gap-1">
                            <h2 class="text-base font-semibold">
                                Disponibilidad por fecha
                            </h2>
                            <p class="text-sm text-muted-foreground">
                                Cierra un día o reemplaza las franjas habituales
                                para esa fecha.
                            </p>
                        </header>
                        <div class="grid gap-4">
                            <div
                                v-for="(exception, index) in form.settings
                                    .exceptions"
                                :key="index"
                                class="grid gap-3 rounded-lg border p-4"
                            >
                                <div class="flex flex-wrap items-end gap-2">
                                    <div class="grid gap-2">
                                        <Label :for="`exception-${index}`"
                                            >Fecha</Label
                                        >
                                        <Input
                                            :id="`exception-${index}`"
                                            v-model="exception.date"
                                            type="date"
                                            required
                                        />
                                    </div>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        @click="
                                            form.settings.exceptions.splice(
                                                index,
                                                1,
                                            );
                                            form.clearErrors();
                                        "
                                    >
                                        Quitar excepción
                                    </Button>
                                </div>
                                <InputError
                                    :message="
                                        form.errors[
                                            `settings.exceptions.${index}.date`
                                        ]
                                    "
                                />
                                <p
                                    v-if="!exception.ranges.length"
                                    class="text-sm text-muted-foreground"
                                >
                                    Sin atención ese día.
                                </p>
                                <div
                                    v-for="(
                                        range, rangeIndex
                                    ) in exception.ranges"
                                    :key="rangeIndex"
                                    class="grid gap-1"
                                >
                                    <div
                                        class="flex flex-wrap items-center gap-2"
                                    >
                                        <AvailabilityTimeSelect
                                            v-model="range.start"
                                            :aria-label="`Inicio de la franja ${rangeIndex + 1}`"
                                        />
                                        <span
                                            aria-hidden="true"
                                            class="text-sm text-muted-foreground"
                                            >a</span
                                        >
                                        <AvailabilityTimeSelect
                                            v-model="range.end"
                                            :aria-label="`Fin de la franja ${rangeIndex + 1}`"
                                        />
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            :aria-label="`Quitar franja ${rangeIndex + 1}`"
                                            @click="
                                                exception.ranges.splice(
                                                    rangeIndex,
                                                    1,
                                                );
                                                form.clearErrors();
                                            "
                                        >
                                            <X aria-hidden="true" />
                                        </Button>
                                    </div>
                                    <InputError
                                        :message="
                                            form.errors[
                                                `settings.exceptions.${index}.ranges.${rangeIndex}.start`
                                            ]
                                        "
                                    />
                                    <InputError
                                        :message="
                                            form.errors[
                                                `settings.exceptions.${index}.ranges.${rangeIndex}.end`
                                            ]
                                        "
                                    />
                                </div>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    class="justify-self-start"
                                    @click="
                                        exception.ranges.push({
                                            start: '',
                                            end: '',
                                        })
                                    "
                                >
                                    <Plus aria-hidden="true" /> Agregar franja
                                </Button>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                class="justify-self-start"
                                @click="
                                    form.settings.exceptions.push({
                                        date: '',
                                        ranges: [],
                                    })
                                "
                            >
                                <Plus aria-hidden="true" /> Agregar excepción
                            </Button>
                        </div>
                    </section>
                </template>
                <section
                    class="grid gap-4"
                    :class="{
                        'lg:grid-rows-[auto_minmax(0,1fr)]': !configuring,
                    }"
                >
                    <header class="grid gap-1">
                        <h2 class="text-base font-semibold">
                            {{
                                configuring
                                    ? 'Vista previa de reservas de clientes'
                                    : 'Calendario'
                            }}
                        </h2>
                        <p class="text-sm text-muted-foreground">
                            {{
                                configuring
                                    ? 'Los puntos indican cuántas sesiones permite la disponibilidad, incluidos los cambios sin guardar.'
                                    : 'Selecciona una fecha para consultar el horario de atención.'
                            }}
                        </p>
                        <p
                            v-if="configuring"
                            class="text-sm text-muted-foreground"
                        >
                            <template
                                v-if="windowEnd && windowEnd < windowStart"
                            >
                                La vigencia termina antes de que se cumpla la
                                anticipación mínima de 48 horas.
                            </template>
                            <template v-else>
                                Ventana de reserva para clientes desde el
                                {{ describeDate(windowStart) }}.
                                {{
                                    windowEnd
                                        ? 'Hasta el ' +
                                          describeDate(windowEnd) +
                                          '.'
                                        : 'Sin fecha de fin configurada.'
                                }}
                                Las franjas semanales se repiten dentro de esta
                                ventana.
                            </template>
                        </p>
                    </header>
                    <div class="grid gap-5 lg:grid-cols-2">
                        <ScheduleCalendar
                            class="self-start"
                            v-model="selectedDate"
                            v-model:month="previewMonth"
                            :today="today"
                            :markers="previewMarkers"
                            :show-capacity="configuring"
                            :exception-dates="exceptionDates"
                            :block-dates="configuring ? undefined : blockDates"
                            :appointment-dates="
                                configuring ? undefined : appointmentDates
                            "
                            :marker-label="
                                configuring
                                    ? 'sesiones reservables'
                                    : 'Con horario de atención'
                            "
                        />
                        <section
                            aria-live="polite"
                            class="grid content-start gap-3 border-t pt-4 lg:border-t-0 lg:border-l lg:pt-0 lg:pl-5"
                        >
                            <h3 class="font-medium capitalize">
                                {{ selectedDateLabel }}
                            </h3>
                            <p
                                v-if="selectedException"
                                class="text-sm font-medium text-primary"
                            >
                                {{
                                    selectedException.ranges.length
                                        ? 'Horario ajustado para esta fecha'
                                        : 'Cierre por excepción'
                                }}
                            </p>
                            <Sheet v-if="!configuring" v-model:open="blockOpen">
                                <SheetTrigger as-child>
                                    <Button
                                        type="button"
                                        :variant="
                                            isMobile ? 'default' : 'outline'
                                        "
                                        class="max-md:fixed max-md:right-4 max-md:bottom-[calc(5.25rem+env(safe-area-inset-bottom))] max-md:z-30 max-md:h-14 max-md:rounded-full max-md:px-5 max-md:shadow-md md:w-fit"
                                    >
                                        <Lock aria-hidden="true" /> Bloquear
                                        horario
                                    </Button>
                                </SheetTrigger>
                                <SheetContent
                                    :side="isMobile ? 'bottom' : 'right'"
                                    class="overflow-y-auto p-4 sm:p-6"
                                    :class="
                                        isMobile
                                            ? 'max-h-[85dvh] rounded-t-xl pb-[max(1rem,env(safe-area-inset-bottom))]'
                                            : 'h-dvh w-full max-w-md sm:max-w-md'
                                    "
                                >
                                    <SheetHeader class="p-0 pr-6">
                                        <SheetTitle
                                            >Bloquear horario</SheetTitle
                                        >
                                        <SheetDescription class="grid gap-1">
                                            <span
                                                class="text-lg leading-snug font-semibold text-foreground capitalize"
                                            >
                                                {{ selectedDateLabel }}
                                            </span>
                                            <span>Hora de Quito</span>
                                        </SheetDescription>
                                    </SheetHeader>
                                    <form
                                        novalidate
                                        class="grid gap-4"
                                        @submit.prevent="reviewBlock"
                                    >
                                        <div class="grid gap-2">
                                            <Label for="block-title"
                                                >Título (opcional)</Label
                                            >
                                            <Input
                                                id="block-title"
                                                v-model="blockForm.title"
                                                maxlength="120"
                                                placeholder="Bloqueo personal"
                                                aria-describedby="block-title-hint"
                                            />
                                            <p
                                                id="block-title-hint"
                                                class="text-sm text-muted-foreground"
                                            >
                                                El título solo lo puedes ver tú.
                                            </p>
                                            <InputError
                                                :message="
                                                    blockForm.errors.title
                                                "
                                            />
                                        </div>
                                        <div class="grid gap-4">
                                            <div class="grid gap-2">
                                                <Label for="block-start"
                                                    >Desde</Label
                                                >
                                                <AvailabilityTimeSelect
                                                    id="block-start"
                                                    v-model="blockForm.start"
                                                    class="w-full"
                                                />
                                                <InputError
                                                    :message="
                                                        blockForm.errors.start
                                                    "
                                                />
                                            </div>
                                            <div class="grid gap-2">
                                                <Label for="block-end"
                                                    >Hasta</Label
                                                >
                                                <AvailabilityTimeSelect
                                                    id="block-end"
                                                    v-model="blockForm.end"
                                                    class="w-full"
                                                />
                                                <InputError
                                                    :message="
                                                        blockForm.errors.end
                                                    "
                                                />
                                            </div>
                                        </div>
                                        <InputError
                                            :message="
                                                blockForm.errors.date ||
                                                confirmationError
                                            "
                                        />
                                        <Button
                                            type="submit"
                                            class="min-h-11 w-full sm:w-fit"
                                            :disabled="
                                                blockForm.processing ||
                                                validating
                                            "
                                        >
                                            Guardar bloqueo
                                        </Button>
                                    </form>
                                </SheetContent>
                            </Sheet>
                            <p
                                v-if="calendarUnavailable"
                                role="alert"
                                class="text-sm text-destructive"
                            >
                                No se pudo cargar la agenda del mes. Actualiza
                                la página para reintentar.
                            </p>
                            <p
                                v-if="!dayEntries.length"
                                class="text-sm text-muted-foreground"
                            >
                                {{
                                    !configuring
                                        ? 'No hay horario de atención configurado para esta fecha.'
                                        : selectedDate < windowStart ||
                                            (windowEnd &&
                                                selectedDate > windowEnd)
                                          ? 'Esta fecha está fuera de la ventana de reserva.'
                                          : 'No hay sesiones reservables para esta fecha.'
                                }}
                            </p>
                            <ul v-else class="divide-y divide-border border-y">
                                <li
                                    v-for="entry in dayEntries"
                                    :key="entry.key"
                                    class="grid gap-2 py-3"
                                >
                                    <div
                                        class="grid grid-cols-[7rem_minmax(0,1fr)] items-baseline gap-3 text-sm"
                                    >
                                        <span
                                            class="font-mono font-medium whitespace-nowrap tabular-nums"
                                        >
                                            {{ dayTime(entry.start) }} – {{
                                                dayTime(entry.end)
                                            }}
                                        </span>
                                        <span
                                            v-if="
                                                !entry.href &&
                                                entry.blockId === null
                                            "
                                            class="text-muted-foreground"
                                        >
                                            {{ entry.label }}
                                        </span>
                                    </div>
                                    <ul
                                        v-if="
                                            entry.href || entry.blockId !== null
                                        "
                                    >
                                        <MobileTableRow
                                            :href="entry.href"
                                            :title="entry.label"
                                            :subtitle="entry.subtitle"
                                            :status="
                                                entry.status
                                                    ? professionalAppointmentStatus(
                                                          entry.status,
                                                      )
                                                    : 'Bloqueo personal'
                                            "
                                        >
                                            <template #icon>
                                                <AppointmentStatusIcon
                                                    v-if="entry.status"
                                                    :status="entry.status"
                                                    operational
                                                    icon-only
                                                />
                                                <span
                                                    v-else
                                                    class="grid size-7 place-items-center rounded-full bg-accent/70 text-primary"
                                                >
                                                    <Lock
                                                        class="size-3.5"
                                                        aria-hidden="true"
                                                    />
                                                </span>
                                            </template>
                                            <template
                                                v-if="entry.blockId !== null"
                                                #actions
                                            >
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon-sm"
                                                    :disabled="
                                                        removingBlock !== null
                                                    "
                                                    :aria-label="`Eliminar bloqueo ${entry.label}`"
                                                    @click="
                                                        reviewRemoveBlock(
                                                            entry.blockId,
                                                        )
                                                    "
                                                >
                                                    <X aria-hidden="true" />
                                                </Button>
                                            </template>
                                        </MobileTableRow>
                                    </ul>
                                </li>
                            </ul>
                        </section>
                    </div>
                </section>
                <div
                    v-if="configuring"
                    class="flex items-center justify-end gap-3 border-t pt-4"
                >
                    <p
                        v-if="form.recentlySuccessful"
                        role="status"
                        class="text-sm text-muted-foreground"
                    >
                        Disponibilidad guardada.
                    </p>
                    <Button
                        type="submit"
                        :disabled="
                            !form.isDirty || form.processing || validating
                        "
                    >
                        Guardar disponibilidad
                    </Button>
                </div>
            </fieldset>
        </form>
        <InputError v-if="!blockOpen" :message="confirmationError" />
        <ManagementConfirmation
            :action="action"
            @confirm="confirm"
            @cancel="cancel"
        />
    </section>
</template>
