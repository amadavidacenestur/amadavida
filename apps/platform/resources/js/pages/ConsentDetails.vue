<script setup lang="ts">
import { Head, Link, setLayoutProps, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { ChevronDown } from '@lucide/vue';
import {
    AccordionContent,
    AccordionHeader,
    AccordionItem,
    AccordionRoot,
    AccordionTrigger,
} from 'reka-ui';
import ConsentPdfViewer from '@/components/ConsentPdfViewer.vue';
import ConsentDeliverySheet from '@/components/ConsentDeliverySheet.vue';
import ConsentDocumentActions from '@/components/ConsentDocumentActions.vue';
import InputError from '@/components/InputError.vue';
import PaymentSheetContent from '@/components/PaymentSheetContent.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Sheet } from '@/components/ui/sheet';
import { index, preview, requestAgain, show, signed } from '@/routes/consents';

type Consent = {
    id: number;
    patient: string;
    template: 'adult' | 'child-adolescent';
    version: string;
    signatureType: 'electronic' | 'handwritten' | null;
    signers: string | null;
    submittedAt: string | null;
};
type HistoryEntry = Consent & {
    assignedBy: string | null;
    assignedAt: string | null;
    submittedBy: string | null;
    instructions: string | null;
};

const props = defineProps<{
    consent: Consent;
    professional: boolean;
    current: boolean;
    history: HistoryEntry[];
}>();
setLayoutProps({
    breadcrumbs: [
        { title: 'Consentimientos', href: index() },
        { title: 'Detalle', href: show(props.consent.id) },
    ],
});
const labels = { adult: 'Adultos', 'child-adolescent': 'Infantojuvenil' };
const dateFormat = new Intl.DateTimeFormat('es-EC', {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: 'America/Guayaquil',
});
const formatDate = (date: string | null) =>
    date ? dateFormat.format(new Date(date)) : '—';
type HistoryEvent = {
    key: string;
    title: string;
    date: string | null;
    actor: string | null;
    kind: 'assignment' | 'delivery';
    entry: HistoryEntry;
};
const events = computed(() =>
    props.history
        .flatMap((entry) => {
            const change: HistoryEvent = {
                key: `assignment-${entry.id}`,
                title: entry.instructions
                    ? 'Profesional solicita una nueva entrega'
                    : 'Profesional asigna el consentimiento',
                date: entry.assignedAt,
                actor: entry.assignedBy,
                kind: 'assignment',
                entry,
            };
            if (!entry.submittedAt) return [change];

            const delivery: HistoryEvent = {
                key: `delivery-${entry.id}`,
                title: 'Cliente entrega el consentimiento',
                date: entry.submittedAt,
                actor: entry.submittedBy,
                kind: 'delivery',
                entry,
            };
            return [delivery, change];
        })
        .sort(
            (a, b) =>
                (b.date ?? '').localeCompare(a.date ?? '') ||
                b.entry.id - a.entry.id,
        ),
);
const expandedEvent = ref<string>();
watch(
    () => events.value[0]?.key,
    (key) => {
        expandedEvent.value = key;
    },
    { immediate: true },
);
const uploadOpen = ref(false);
const requestOpen = ref(false);
const previewOpen = ref(false);
const previewId = ref<number | null>(null);
const newRequest = useForm({ instructions: '' });

function openPreview(id: number) {
    previewId.value = id;
    previewOpen.value = true;
}

function requestNewDelivery() {
    newRequest.post(requestAgain.url(props.consent.id), {
        onSuccess: () => {
            requestOpen.value = false;
            newRequest.resetAndClearErrors();
        },
    });
}
</script>

<template>
    <Head title="Detalle del consentimiento" />
    <section class="mx-auto grid w-full max-w-4xl gap-6 p-4 sm:p-6">
        <header class="grid gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-xl font-semibold">{{ consent.patient }}</h1>
                <Badge variant="outline">{{
                    consent.submittedAt ? 'Entregado' : 'Pendiente de entrega'
                }}</Badge>
            </div>
            <p class="text-sm text-muted-foreground">
                {{ labels[consent.template] }} · {{ consent.version }}
            </p>
            <div class="grid gap-2 sm:flex sm:flex-wrap">
                <ConsentDocumentActions
                    :id="consent.id"
                    :delivered="Boolean(consent.submittedAt)"
                    :professional="professional || !current"
                    @upload="uploadOpen = true"
                />
                <Button
                    v-if="consent.submittedAt"
                    variant="outline"
                    class="min-h-11"
                    @click="openPreview(consent.id)"
                    >Ver documento firmado</Button
                >
                <Button
                    v-if="professional && current && consent.submittedAt"
                    class="min-h-11"
                    @click="requestOpen = true"
                    >Solicitar nueva entrega</Button
                >
                <Button
                    v-if="!current && history[0]"
                    as-child
                    variant="outline"
                    class="min-h-11"
                    ><Link :href="show(history[0].id)"
                        >Ver solicitud vigente</Link
                    ></Button
                >
            </div>
        </header>
        <section
            class="grid gap-3 border-t pt-4"
            aria-labelledby="consent-history-heading"
        >
            <h2 id="consent-history-heading" class="font-semibold">
                Historial de asignaciones y entregas
            </h2>
            <AccordionRoot
                v-model="expandedEvent"
                type="single"
                collapsible
                class="divide-y border-y"
            >
                <AccordionItem
                    v-for="event in events"
                    :key="event.key"
                    :value="event.key"
                >
                    <AccordionHeader>
                        <AccordionTrigger
                            class="group flex w-full items-start justify-between gap-3 py-4 text-left focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <span class="grid min-w-0 gap-1">
                                <strong class="text-sm">{{
                                    event.title
                                }}</strong>
                                <span class="text-xs text-muted-foreground">
                                    <time
                                        v-if="event.date"
                                        :datetime="event.date"
                                        >{{ formatDate(event.date) }}</time
                                    >
                                    <span v-else>Fecha sin registrar</span>
                                    <span v-if="event.actor">
                                        · {{ event.actor }}</span
                                    >
                                </span>
                            </span>
                            <ChevronDown
                                class="mt-1 size-4 shrink-0 text-muted-foreground group-data-[state=open]:rotate-180"
                                aria-hidden="true"
                            />
                        </AccordionTrigger>
                    </AccordionHeader>
                    <AccordionContent class="grid gap-3 pb-4 text-sm">
                        <template v-if="event.kind === 'delivery'">
                            <dl
                                class="grid gap-2 sm:grid-cols-[auto_1fr] sm:gap-x-4"
                            >
                                <dt class="text-muted-foreground">
                                    Firmado por
                                </dt>
                                <dd class="wrap-anywhere">
                                    {{ event.entry.signers ?? 'Sin registro' }}
                                </dd>
                                <dt
                                    v-if="event.entry.signatureType"
                                    class="text-muted-foreground"
                                >
                                    Tipo de firma
                                </dt>
                                <dd v-if="event.entry.signatureType">
                                    {{
                                        event.entry.signatureType ===
                                        'electronic'
                                            ? 'Firma electrónica'
                                            : 'Firma física'
                                    }}
                                </dd>
                            </dl>
                            <Button
                                type="button"
                                variant="outline"
                                class="min-h-11 w-full sm:w-fit"
                                @click="openPreview(event.entry.id)"
                                >Ver PDF de esta entrega</Button
                            >
                        </template>
                        <template v-else-if="event.entry.instructions">
                            <p class="text-muted-foreground">
                                Indicaciones para el cliente
                            </p>
                            <p class="wrap-anywhere whitespace-pre-wrap">
                                {{ event.entry.instructions }}
                            </p>
                        </template>
                        <p v-else class="text-muted-foreground">
                            {{ labels[event.entry.template] }} ·
                            {{ event.entry.version }}
                        </p>
                    </AccordionContent>
                </AccordionItem>
            </AccordionRoot>
        </section>
    </section>
    <ConsentDeliverySheet
        v-if="uploadOpen"
        v-model:open="uploadOpen"
        :selected="consent"
        detail
    />
    <Sheet v-model:open="requestOpen">
        <PaymentSheetContent
            title="Solicitar nueva entrega"
            description="La entrega anterior quedará en el historial. El cliente recibirá un aviso para consultar las indicaciones."
        >
            <form
                novalidate
                class="grid content-start gap-4"
                @submit.prevent="requestNewDelivery"
            >
                <div class="grid gap-2">
                    <Label for="consent-instructions"
                        >Observación o indicaciones para el cliente</Label
                    >
                    <textarea
                        id="consent-instructions"
                        v-model="newRequest.instructions"
                        rows="5"
                        maxlength="1000"
                        class="rounded-md border border-input bg-background p-3 text-sm"
                    />
                    <InputError :message="newRequest.errors.instructions" />
                </div>
                <Button
                    type="submit"
                    class="min-h-11"
                    :disabled="
                        newRequest.processing || !newRequest.instructions.trim()
                    "
                    >Confirmar nueva solicitud</Button
                >
            </form>
        </PaymentSheetContent>
    </Sheet>
    <Sheet v-model:open="previewOpen">
        <PaymentSheetContent
            title="Consentimiento firmado"
            class="md:max-w-3xl"
            description="Vista previa de la entrega seleccionada."
        >
            <template v-if="previewId !== null && previewOpen">
                <ConsentPdfViewer
                    :key="previewId"
                    :url="preview.url(previewId)"
                />
                <Button
                    as-child
                    variant="outline"
                    class="min-h-11 w-full sm:w-fit"
                    ><a :href="signed.url(previewId)"
                        >Descargar PDF firmado</a
                    ></Button
                >
            </template>
        </PaymentSheetContent>
    </Sheet>
</template>
