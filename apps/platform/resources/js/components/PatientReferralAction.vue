<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ArrowUpRight } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import ManagementConfirmation from '@/components/ManagementConfirmation.vue';
import PaymentSheetContent from '@/components/PaymentSheetContent.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Sheet, SheetTrigger } from '@/components/ui/sheet';
import { useManagementConfirmation } from '@/composables/useManagementConfirmation';

const props = defineProps<{
    url: string;
    options: { id: number; name: string }[];
}>();
const open = ref(false);
const referral = useForm({ target_professional_id: '', description: '' });
const { action, validating, error, review, confirm, cancel } =
    useManagementConfirmation();

function reviewReferral() {
    void review(
        {
            title: 'Confirmar derivación',
            description:
                'El profesional seleccionado atenderá las nuevas citas. Las citas existentes conservan su profesional.',
            apply: () =>
                referral.patch(props.url, {
                    preserveScroll: true,
                    onSuccess: () => {
                        open.value = false;
                        referral.resetAndClearErrors();
                    },
                }),
        },
        {
            url: props.url,
            method: 'patch',
            data: () => referral.data(),
            setErrors: (errors) => referral.clearErrors().setError(errors),
        },
    );
}
</script>

<template>
    <Sheet v-model:open="open">
        <SheetTrigger as-child>
            <Button
                type="button"
                variant="outline"
                class="h-full min-h-14 w-full flex-col gap-1 whitespace-normal"
            >
                <ArrowUpRight aria-hidden="true" /> Derivar paciente
            </Button>
        </SheetTrigger>
        <PaymentSheetContent
            title="Derivar paciente"
            description="Selecciona quién continuará la atención y registra el motivo de la derivación."
        >
            <p v-if="!options.length" class="text-sm text-muted-foreground">
                No hay otro profesional disponible.
            </p>
            <form
                v-else
                novalidate
                class="grid gap-4"
                @submit.prevent="reviewReferral"
            >
                <div class="grid gap-2">
                    <Label for="referral-target">Profesional de destino</Label>
                    <Select v-model="referral.target_professional_id">
                        <SelectTrigger id="referral-target" class="w-full"
                            ><SelectValue placeholder="Seleccionar profesional"
                        /></SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="option in options"
                                :key="option.id"
                                :value="String(option.id)"
                                >{{ option.name }}</SelectItem
                            >
                        </SelectContent>
                    </Select>
                    <InputError
                        :message="referral.errors.target_professional_id"
                    />
                </div>
                <div class="grid gap-2">
                    <Label for="referral-description"
                        >Motivo de la derivación (obligatorio)</Label
                    >
                    <textarea
                        id="referral-description"
                        v-model="referral.description"
                        rows="4"
                        class="rounded-md border border-input bg-background p-3 text-sm"
                    />
                    <InputError :message="referral.errors.description" />
                </div>
                <InputError :message="error" />
                <Button
                    type="submit"
                    class="min-h-11 w-full"
                    :disabled="validating || referral.processing"
                    >Revisar derivación</Button
                >
            </form>
        </PaymentSheetContent>
        <ManagementConfirmation
            :action="action"
            @confirm="confirm"
            @cancel="cancel"
        />
    </Sheet>
</template>
