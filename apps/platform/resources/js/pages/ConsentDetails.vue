<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import {
    ChevronDown,
    ClipboardPlus,
    Download,
    FileCheck2,
    FilePenLine,
    FileSearch,
    Upload,
} from '@lucide/vue';
import {
    AccordionContent,
    AccordionHeader,
    AccordionItem,
    AccordionRoot,
    AccordionTrigger,
} from 'reka-ui';
import PdfDocumentViewer from '@/components/PdfDocumentViewer.vue';
import ConsentDeliverySheet from '@/components/ConsentDeliverySheet.vue';
import ConsentSignedSheet from '@/components/ConsentSignedSheet.vue';
import PaymentSheetContent from '@/components/PaymentSheetContent.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Sheet } from '@/components/ui/sheet';
import {
    consentStatus,
    consentStatusClass,
    describeConsentTimestamp,
} from '@/lib/consentPresentation';
import { index, show, template } from '@/routes/consents';

type Consent = {
    id: number;
    patient: string;
    template: 'adult' | 'child-adolescent';
    version: string;
    signatureType: 'electronic' | 'handwritten' | null;
    signers: string | null;
    submittedAt: string | null;
    reviewedAt: string | null;
};
type HistoryEntry = Consent & {
    assignedBy: string | null;
    assignedAt: string | null;
    submittedBy: string | null;
    reviewedBy: string | null;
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
type HistoryEvent = {
    key: string;
    title: string;
    date: string | null;
    actor: string | null;
    kind: 'assignment' | 'delivery' | 'review';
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
            if (!entry.reviewedAt) return [delivery, change];

            const reviewed: HistoryEvent = {
                key: `review-${entry.id}`,
                title: 'Profesional revisa el consentimiento',
                date: entry.reviewedAt,
                actor: entry.reviewedBy,
                kind: 'review',
                entry,
            };
            return [reviewed, delivery, change];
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
const previewOpen = ref(false);
const templateOpen = ref(false);
const previewId = ref<number | null>(null);

function openPreview(id: number) {
    previewId.value = id;
    previewOpen.value = true;
}
</script>

<template>
    <Head title="Detalle del consentimiento" />
    <section class="mx-auto grid w-full max-w-4xl gap-6 p-4 sm:p-6">
        <header class="grid gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-xl font-semibold">{{ consent.patient }}</h1>
                <Badge variant="outline" :class="consentStatusClass(consent)">{{
                    consentStatus(consent)
                }}</Badge>
            </div>
            <p class="text-sm text-muted-foreground">
                {{ labels[consent.template] }} · {{ consent.version }}
            </p>
            <div class="grid gap-2 sm:flex sm:flex-wrap">
                <Button
                    v-if="!professional && current && !consent.submittedAt"
                    class="min-h-11"
                    @click="uploadOpen = true"
                >
                    <Upload aria-hidden="true" /> Entregar PDF firmado
                </Button>
                <Button
                    v-if="consent.submittedAt"
                    variant="outline"
                    class="min-h-11"
                    @click="openPreview(consent.id)"
                    >Ver documento firmado</Button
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
        <section class="grid gap-2 border-t pt-4">
            <h2 class="font-semibold">Formulario oficial</h2>
            <Button
                type="button"
                variant="outline"
                class="min-h-11 w-full sm:w-fit"
                @click="templateOpen = true"
            >
                <FileSearch aria-hidden="true" /> Ver formulario
            </Button>
        </section>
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
                            <span
                                class="grid size-8 shrink-0 place-items-center rounded-full bg-accent text-primary"
                            >
                                <component
                                    :is="
                                        event.kind === 'delivery'
                                            ? Upload
                                            : event.kind === 'review'
                                              ? FileCheck2
                                              : event.entry.instructions
                                                ? FilePenLine
                                                : ClipboardPlus
                                    "
                                    class="size-4"
                                    aria-hidden="true"
                                />
                            </span>
                            <span class="grid min-w-0 flex-1 gap-1">
                                <strong class="text-sm">{{
                                    event.title
                                }}</strong>
                                <span class="text-xs text-muted-foreground">
                                    <time
                                        v-if="event.date"
                                        :datetime="event.date"
                                        class="grid gap-0.5"
                                    >
                                        <span>{{
                                            describeConsentTimestamp(event.date)
                                                .day
                                        }}</span>
                                        <span
                                            >{{
                                                describeConsentTimestamp(
                                                    event.date,
                                                ).time
                                            }}<template v-if="event.actor">
                                                · {{ event.actor }}</template
                                            ></span
                                        >
                                    </time>
                                    <span v-else>Fecha sin registrar</span>
                                    <span v-if="!event.date && event.actor">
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
                    <AccordionContent class="grid gap-3 pb-4 pl-11 text-sm">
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
                        <p
                            v-else-if="event.kind === 'review'"
                            class="text-muted-foreground"
                        >
                            Revisión manual del documento registrado.
                        </p>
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
    <ConsentSignedSheet
        v-if="previewOpen && previewId !== null"
        v-model:open="previewOpen"
        :consent-id="previewId"
        :can-manage="professional && current && previewId === consent.id"
        :reviewed="Boolean(consent.reviewedAt)"
    />
    <Sheet v-model:open="templateOpen">
        <PaymentSheetContent
            title="Formulario oficial"
            :description="`${labels[consent.template]} · ${consent.version}`"
            class="md:max-w-3xl"
        >
            <PdfDocumentViewer
                label="Formulario oficial de consentimiento"
                v-if="templateOpen"
                :url="template.url(consent.id)"
            />
            <Button
                v-if="!professional"
                as-child
                variant="outline"
                class="min-h-11 w-full"
            >
                <a :href="template.url(consent.id, { query: { download: 1 } })">
                    <Download aria-hidden="true" /> Descargar formulario
                </a>
            </Button>
        </PaymentSheetContent>
    </Sheet>
</template>
