<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PaymentSheetContent from '@/components/PaymentSheetContent.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Sheet } from '@/components/ui/sheet';
import { submit } from '@/routes/consents';

const props = defineProps<{
    selected: { id: number; patient: string; template: string };
    detail?: boolean;
}>();
const open = defineModel<boolean>('open', { required: true });
const delivery = useForm({
    signature_type: '',
    signers: '',
    document: null as File | null,
});

function deliver() {
    delivery.post(
        submit.url(props.selected.id, {
            query: props.detail ? { detail: 1 } : {},
        }),
        {
            onSuccess: () => {
                open.value = false;
                delivery.reset();
            },
        },
    );
}
</script>

<template>
    <Sheet v-model:open="open">
        <PaymentSheetContent
            title="Entregar consentimiento"
            description="Adjunta el PDF firmado electrónicamente o el escaneo del documento con firma física."
        >
            <form
                novalidate
                class="grid content-start gap-4"
                @submit.prevent="deliver"
            >
                <div class="grid gap-2">
                    <Label for="consent-signature">Tipo de firma</Label>
                    <select
                        id="consent-signature"
                        v-model="delivery.signature_type"
                        class="min-h-11 rounded-md border border-input bg-background px-3"
                    >
                        <option value="" disabled>Seleccionar</option>
                        <option value="electronic">Firma electrónica</option>
                        <option value="handwritten">
                            Firma física escaneada
                        </option>
                    </select>
                    <InputError :message="delivery.errors.signature_type" />
                </div>
                <div
                    v-if="selected?.template === 'child-adolescent'"
                    class="grid gap-2"
                >
                    <Label for="consent-signers"
                        >Nombres de los padres o representantes que
                        firmaron</Label
                    >
                    <Input
                        id="consent-signers"
                        v-model="delivery.signers"
                        maxlength="500"
                    />
                    <InputError :message="delivery.errors.signers" />
                </div>
                <p v-else class="text-sm">Firma de {{ selected?.patient }}.</p>
                <div class="grid gap-2">
                    <Label for="consent-document">PDF firmado</Label>
                    <Input
                        id="consent-document"
                        type="file"
                        accept="application/pdf,.pdf"
                        @change="
                            delivery.document =
                                ($event.target as HTMLInputElement)
                                    .files?.[0] ?? null
                        "
                    />
                    <p class="text-xs text-muted-foreground">
                        Tamaño máximo de 5 MB.
                    </p>
                    <InputError :message="delivery.errors.document" />
                </div>
                <Button
                    type="submit"
                    class="min-h-11"
                    :disabled="delivery.processing"
                    >Confirmar entrega</Button
                >
            </form>
        </PaymentSheetContent>
    </Sheet>
</template>
