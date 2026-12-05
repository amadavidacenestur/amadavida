<script setup lang="ts">
import { FileCheck2, FilePenLine } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import PdfDocumentViewer from '@/components/PdfDocumentViewer.vue';
import InputError from '@/components/InputError.vue';
import PaymentSheetContent from '@/components/PaymentSheetContent.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Sheet } from '@/components/ui/sheet';
import { preview, requestAgain, review, signed } from '@/routes/consents';

const props = defineProps<{
    consentId: number;
    canManage: boolean;
    reviewed: boolean;
}>();
const open = defineModel<boolean>('open', { required: true });
const step = ref<'preview' | 'review' | 'request'>('preview');
const reviewForm = useForm<{ review?: string }>({});
const newRequest = useForm({ instructions: '' });

function markReviewed() {
    reviewForm.patch(review.url(props.consentId), {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    });
}

function requestNewDelivery() {
    newRequest.post(requestAgain.url(props.consentId), {
        onSuccess: () => {
            open.value = false;
        },
    });
}
</script>

<template>
    <Sheet v-model:open="open">
        <PaymentSheetContent
            title="Consentimiento firmado"
            description="Consulta el documento de la entrega seleccionada."
            class="md:max-w-3xl"
        >
            <template v-if="step === 'preview'">
                <PdfDocumentViewer
                    label="Consentimiento firmado"
                    :url="preview.url(consentId)"
                    downloadable
                />
                <div v-if="canManage" class="grid grid-cols-2 gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        class="h-auto min-h-11 whitespace-normal"
                        @click="step = 'request'"
                    >
                        <FilePenLine aria-hidden="true" /> Solicitar nueva
                        entrega
                    </Button>
                    <Button
                        type="button"
                        class="h-auto min-h-11 whitespace-normal"
                        :disabled="reviewed"
                        @click="step = 'review'"
                    >
                        <FileCheck2 aria-hidden="true" />
                        {{ reviewed ? 'Ya revisado' : 'Marcar como revisado' }}
                    </Button>
                </div>
                <Button
                    as-child
                    variant="outline"
                    class="min-h-11 w-full sm:w-fit"
                >
                    <a :href="signed.url(consentId)">Descargar PDF firmado</a>
                </Button>
            </template>
            <form
                v-else-if="step === 'review'"
                novalidate
                class="grid gap-3"
                @submit.prevent="markReviewed"
            >
                <p class="text-sm">
                    Confirma que revisaste el documento. Se registrará tu nombre
                    y se avisará al cliente.
                </p>
                <InputError :message="reviewForm.errors.review" />
                <div class="grid grid-cols-2 gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        class="min-h-11"
                        @click="step = 'preview'"
                        >Volver</Button
                    >
                    <Button
                        type="submit"
                        class="min-h-11"
                        :disabled="reviewForm.processing"
                        >Confirmar revisión</Button
                    >
                </div>
            </form>
            <form
                v-else
                novalidate
                class="grid gap-3"
                @submit.prevent="requestNewDelivery"
            >
                <p class="text-sm">
                    El cliente recibirá las indicaciones y la entrega anterior
                    quedará en el historial.
                </p>
                <Label for="consent-correction"
                    >Indicaciones para el cliente</Label
                >
                <textarea
                    id="consent-correction"
                    v-model="newRequest.instructions"
                    rows="5"
                    maxlength="1000"
                    class="rounded-md border border-input bg-background p-3 text-sm"
                />
                <InputError :message="newRequest.errors.instructions" />
                <div class="grid grid-cols-2 gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        class="min-h-11"
                        @click="step = 'preview'"
                        >Volver</Button
                    >
                    <Button
                        type="submit"
                        class="h-auto min-h-11 whitespace-normal"
                        :disabled="
                            newRequest.processing ||
                            !newRequest.instructions.trim()
                        "
                        >Confirmar nueva solicitud</Button
                    >
                </div>
            </form>
        </PaymentSheetContent>
    </Sheet>
</template>
