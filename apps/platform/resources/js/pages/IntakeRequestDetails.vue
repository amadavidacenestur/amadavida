<script setup lang="ts">
import { Head, Link, setLayoutProps, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppointmentPaymentSheet from '@/components/AppointmentPaymentSheet.vue';
import InputError from '@/components/InputError.vue';
import IntakeStatusBadge from '@/components/IntakeStatusBadge.vue';
import { Button } from '@/components/ui/button';
import { internalAppointments, showInternalAppointment } from '@/routes/agenda';
import { showClient } from '@/routes/staff';
import type { IntakeInterview } from '@/types/intake';
import { createClient, index, show } from '@/routes/intake';
import { describeMoment } from '@/lib/localDate';

const props = defineProps<{
    intake: {
        id: number;
        name: string;
        email: string;
        whatsapp: string;
        received_at: string | null;
        reason: string;
    };
    interview: IntakeInterview | null;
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
const profileForm = useForm<{ profile?: string }>({});

function saveProfile() {
    profileForm.post(createClient.url(props.intake.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <section class="mx-auto grid w-full max-w-3xl gap-6 p-4 sm:p-6">
        <Head title="Detalle de solicitud" />
        <h1 class="text-xl font-semibold wrap-anywhere">{{ intake.name }}</h1>
        <dl class="grid gap-4 text-sm">
            <div v-if="intake.received_at">
                <dt class="text-muted-foreground">Recibida</dt>
                <dd>
                    <time :datetime="intake.received_at">{{
                        describeMoment(intake.received_at)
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
            <div>
                <dt class="text-muted-foreground">Motivo de consulta</dt>
                <dd class="wrap-anywhere whitespace-pre-wrap">
                    {{ intake.reason }}
                </dd>
            </div>
        </dl>
        <section class="grid gap-3 border-t pt-5">
            <h2 class="text-lg font-semibold">Entrevista inicial</h2>
            <IntakeStatusBadge :interview="interview" />
            <div class="grid gap-2 sm:flex">
                <Button as-child class="min-h-11 w-full sm:w-fit">
                    <Link
                        :href="
                            interview
                                ? showInternalAppointment(interview.id)
                                : internalAppointments({
                                      query: {
                                          request: 1,
                                          intake_request_id: intake.id,
                                      },
                                  })
                        "
                    >
                        {{
                            interview ? 'Ver entrevista' : 'Agendar entrevista'
                        }}
                    </Link>
                </Button>
                <Button
                    v-if="interview?.status === 'held'"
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
                v-if="interview?.status === 'held'"
                v-model:open="paymentOpen"
                :appointment-id="interview.id"
                :verifying="Boolean(interview.receipt)"
                :receipt="interview.receipt"
                from="intake-details"
                can-confirm
            />
            <div v-if="interview?.status === 'confirmed'" class="grid gap-2">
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
                        :disabled="profileForm.processing"
                        @click="saveProfile"
                    >
                        Crear perfil de cliente
                    </Button>
                    <InputError :message="profileForm.errors.profile" />
                </template>
            </div>
        </section>
        <div class="grid gap-2 border-t pt-5 sm:flex">
            <Button
                v-if="whatsappUrl"
                as-child
                class="min-h-11 w-full sm:w-auto"
            >
                <a :href="whatsappUrl">Abrir WhatsApp</a>
            </Button>
            <Button
                as-child
                variant="outline"
                class="min-h-11 w-full sm:w-auto"
            >
                <a :href="`mailto:${intake.email}`">Enviar correo</a>
            </Button>
        </div>
    </section>
</template>
