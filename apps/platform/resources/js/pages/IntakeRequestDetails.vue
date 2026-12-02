<script setup lang="ts">
import { Head, Link, setLayoutProps, useForm } from '@inertiajs/vue3';
import { ChevronRight, Mail, MessageCircle } from '@lucide/vue';
import { nextTick, ref } from 'vue';
import CreateIntakeClientConfirmation from '@/components/CreateIntakeClientConfirmation.vue';
import Item from '@/components/ui/item/Item.vue';
import AppointmentPaymentSheet from '@/components/AppointmentPaymentSheet.vue';
import InputError from '@/components/InputError.vue';
import IntakeStatusBadge from '@/components/IntakeStatusBadge.vue';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { useMobileViewport } from '@/composables/useMobileViewport';
import { Label } from '@/components/ui/label';
import { Button } from '@/components/ui/button';
import { internalAppointments, showInternalAppointment } from '@/routes/agenda';
import { showClient } from '@/routes/staff';
import {
    canCreateIntakeClient,
    interviewOutcomes,
    type IntakeInterview,
} from '@/types/intake';
import { discard, index, show } from '@/routes/intake';
import { describeCompactMoment } from '@/lib/localDate';

const props = defineProps<{
    intake: {
        id: number;
        name: string;
        email: string;
        whatsapp: string;
        received_at: string | null;
        reason: string;
        discarded: boolean;
        discard_reason: string | null;
    };
    interview: IntakeInterview | null;
    last_no_show: boolean;
    referral_name: string | null;
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Solicitudes', href: index() },
        { title: 'Detalle de solicitud', href: show(props.intake.id) },
    ],
});

const whatsappUrl = /^\+[1-9]\d+$/.test(props.intake.whatsapp)
    ? `https://wa.me/${props.intake.whatsapp.slice(1)}`
    : null;
const paymentOpen = ref(false);
const profileOpen = ref(false);
const confirmDiscard = ref(false);
const isMobile = useMobileViewport();
const discardReason = ref<HTMLTextAreaElement | null>(null);

async function openDiscard() {
    confirmDiscard.value = true;
    if (!isMobile.value) {
        await nextTick();
        discardReason.value?.focus();
    }
}
const discardForm = useForm<{ discard?: string; reason: string }>({
    reason: '',
});

function discardRequest() {
    discardForm.patch(discard.url(props.intake.id), {
        preserveScroll: true,
        onSuccess: () => {
            confirmDiscard.value = false;
            discardForm.reset();
        },
    });
}
</script>

<template>
    <section class="mx-auto grid w-full max-w-3xl gap-6 p-4 sm:p-6">
        <Head title="Detalle de solicitud" />
        <h1 class="text-xl font-semibold wrap-anywhere">{{ intake.name }}</h1>
        <div class="grid gap-2 sm:flex">
            <Button
                v-if="whatsappUrl"
                as-child
                class="min-h-11 w-full sm:w-auto"
            >
                <a :href="whatsappUrl"
                    ><MessageCircle aria-hidden="true" /> WhatsApp</a
                >
            </Button>
            <Button
                as-child
                variant="outline"
                class="min-h-11 w-full sm:w-auto"
            >
                <a :href="`mailto:${intake.email}`"
                    ><Mail aria-hidden="true" /> Enviar correo</a
                >
            </Button>
        </div>
        <section
            aria-labelledby="intake-reason-heading"
            class="grid gap-2 rounded-lg border-l-2 border-primary/40 bg-muted p-4"
        >
            <h2 id="intake-reason-heading" class="font-semibold">
                Motivo de consulta
            </h2>
            <p
                class="text-sm leading-relaxed wrap-anywhere whitespace-pre-wrap"
            >
                {{ intake.reason }}
            </p>
        </section>
        <dl class="grid gap-4 text-sm">
            <div v-if="intake.received_at">
                <dt class="text-muted-foreground">Recibida</dt>
                <dd>
                    <time :datetime="intake.received_at">{{
                        describeCompactMoment(intake.received_at)
                    }}</time>
                </dd>
            </div>
            <div>
                <dt class="text-muted-foreground">Correo electrónico</dt>
                <dd class="wrap-anywhere">{{ intake.email }}</dd>
            </div>
            <div>
                <dt class="text-muted-foreground">WhatsApp</dt>
                <dd>{{ intake.whatsapp }}</dd>
            </div>

            <div v-if="intake.discarded && intake.discard_reason">
                <dt class="text-muted-foreground">Motivo del descarte</dt>
                <dd class="wrap-anywhere whitespace-pre-wrap">
                    {{ intake.discard_reason }}
                </dd>
            </div>
        </dl>
        <section class="grid gap-3 border-t pt-5">
            <Item
                title="Entrevista inicial"
                :subtitle="
                    interview?.outcome
                        ? interviewOutcomes[interview.outcome]
                        : last_no_show
                          ? 'No asistió a la última entrevista'
                          : undefined
                "
                :href="
                    interview
                        ? showInternalAppointment.url(interview.id, {
                              query: { from: 'intake-details' },
                          })
                        : undefined
                "
            >
                <template #indicator>
                    <span class="flex items-center gap-2">
                        <IntakeStatusBadge
                            :interview="interview"
                            :discarded="intake.discarded"
                        />
                        <ChevronRight
                            v-if="interview"
                            class="size-4 text-muted-foreground"
                            aria-hidden="true"
                        />
                    </span>
                </template>
                <div
                    v-if="interview?.outcome === 'refer' || last_no_show"
                    class="grid gap-1 text-muted-foreground"
                >
                    <p v-if="referral_name">
                        Profesional de la derivación · {{ referral_name }}
                    </p>
                    <p v-if="interview?.outcome === 'refer'">
                        Contacta a la persona solicitante y coordina el
                        siguiente paso con el profesional de destino.
                    </p>
                    <p v-if="last_no_show">
                        Coordina una nueva fecha con la persona solicitante.
                    </p>
                </div>
            </Item>
            <div class="grid gap-2 sm:flex">
                <Button
                    v-if="!interview && !intake.discarded"
                    as-child
                    class="min-h-11 w-full sm:w-fit"
                >
                    <Link
                        :href="
                            internalAppointments({
                                query: {
                                    request: 1,
                                    intake_request_id: intake.id,
                                },
                            })
                        "
                    >
                        Agendar entrevista
                    </Link>
                </Button>
                <Button
                    v-if="!intake.discarded && interview?.status === 'held'"
                    type="button"
                    variant="outline"
                    class="min-h-11 w-full sm:w-fit"
                    @click="paymentOpen = true"
                >
                    {{
                        interview.receipt ? 'Confirmar pago' : 'Registrar pago'
                    }}
                </Button>
            </div>
            <AppointmentPaymentSheet
                v-if="!intake.discarded && interview?.status === 'held'"
                v-model:open="paymentOpen"
                :appointment-id="interview.id"
                :verifying="Boolean(interview.receipt)"
                :receipt="interview.receipt"
                from="intake-details"
                can-confirm
            />
            <div
                v-if="
                    interview &&
                    (interview.client_id ||
                        canCreateIntakeClient(interview, intake.discarded))
                "
                class="grid gap-2"
            >
                <Button
                    v-if="interview.client_id"
                    as-child
                    variant="outline"
                    class="min-h-11 w-full sm:w-fit"
                >
                    <Link :href="showClient(interview.client_id)"
                        >Ver perfil del cliente</Link
                    >
                </Button>
                <template v-else>
                    <p class="text-sm text-muted-foreground">
                        Se usará el nombre y el correo de la solicitud para
                        crear la cuenta y enviar la invitación de activación.
                    </p>
                    <Button
                        type="button"
                        class="min-h-11 w-full sm:w-fit"
                        @click="profileOpen = true"
                    >
                        Crear perfil de cliente
                    </Button>
                    <CreateIntakeClientConfirmation
                        v-model:open="profileOpen"
                        :intake="intake"
                    />
                </template>
            </div>
        </section>

        <section
            v-if="!intake.discarded && !interview?.client_id"
            class="grid gap-3 border-t pt-5"
        >
            <Button
                v-if="!confirmDiscard"
                type="button"
                variant="outline"
                class="min-h-11 w-full sm:w-fit"
                @click="openDiscard"
            >
                Descartar solicitud
            </Button>
            <component
                :is="isMobile ? Sheet : 'div'"
                v-else
                v-bind="isMobile ? { open: confirmDiscard } : {}"
                @update:open="confirmDiscard = $event"
            >
                <component
                    :is="isMobile ? SheetContent : 'div'"
                    v-bind="isMobile ? { side: 'bottom' } : {}"
                    :class="
                        isMobile
                            ? 'max-h-[85dvh] overflow-y-auto rounded-t-xl p-4 pb-[max(1rem,env(safe-area-inset-bottom))]'
                            : 'grid gap-3'
                    "
                    @open-auto-focus.prevent
                >
                    <SheetHeader v-if="isMobile" class="p-0 pr-6">
                        <SheetTitle>Descartar solicitud</SheetTitle>
                        <SheetDescription
                            >Las citas y pagos registrados se
                            conservan.</SheetDescription
                        >
                    </SheetHeader>
                    <p v-else class="text-sm">
                        Las citas y pagos registrados se conservan al descartar
                        la solicitud.
                    </p>
                    <form
                        novalidate
                        class="grid gap-3"
                        @submit.prevent="discardRequest"
                    >
                        <div class="grid gap-2">
                            <Label for="discard-reason"
                                >Motivo del descarte (obligatorio)</Label
                            >
                            <textarea
                                id="discard-reason"
                                ref="discardReason"
                                v-model="discardForm.reason"
                                maxlength="1000"
                                rows="3"
                                :aria-invalid="
                                    Boolean(discardForm.errors.reason)
                                "
                                aria-describedby="discard-reason-error"
                                class="rounded-md border border-input bg-background px-3 py-2 text-base focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            />
                            <InputError
                                id="discard-reason-error"
                                :message="discardForm.errors.reason"
                            />
                        </div>
                        <div class="grid gap-2 sm:flex">
                            <Button
                                type="submit"
                                variant="destructive"
                                class="min-h-11"
                                :disabled="
                                    discardForm.processing ||
                                    !discardForm.reason.trim()
                                "
                            >
                                Confirmar descarte
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                class="min-h-11"
                                :disabled="discardForm.processing"
                                @click="confirmDiscard = false"
                            >
                                Volver
                            </Button>
                        </div>
                        <InputError :message="discardForm.errors.discard" />
                    </form>
                </component>
            </component>
        </section>
    </section>
</template>
