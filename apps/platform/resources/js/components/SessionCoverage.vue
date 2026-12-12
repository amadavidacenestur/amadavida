<script setup lang="ts">
import InputError from '@/components/InputError.vue';

defineProps<{
    patientPackage: {
        id: number;
        remaining: number;
        discountConfirmed: boolean | null;
    };
    error?: string;
    publicBooking?: boolean;
}>();
const selected = defineModel<string>({ required: true });
</script>

<template>
    <fieldset class="grid min-w-0 grid-cols-2 gap-2">
        <legend class="mb-2 text-sm font-medium">Cobertura de la sesión</legend>
        <label class="cursor-pointer">
            <input
                v-model="selected"
                type="radio"
                name="session-coverage"
                value=""
                class="peer sr-only"
            />
            <span
                class="grid h-full min-h-14 content-center rounded-md border px-3 py-2 text-sm peer-checked:border-primary peer-checked:bg-accent peer-focus-visible:ring-2"
            >
                {{ publicBooking ? 'Pago individual' : 'Cobro individual' }}
            </span>
        </label>
        <label class="cursor-pointer">
            <input
                v-model="selected"
                type="radio"
                name="session-coverage"
                :value="String(patientPackage.id)"
                class="peer sr-only"
            />
            <span
                class="grid h-full min-h-14 content-center rounded-md border px-3 py-2 text-sm peer-checked:border-primary peer-checked:bg-accent peer-focus-visible:ring-2"
            >
                Paquete
                <small class="text-muted-foreground"
                    >{{ patientPackage.remaining }}
                    {{
                        patientPackage.remaining === 1
                            ? 'sesión disponible'
                            : 'sesiones disponibles'
                    }}</small
                >
            </span>
        </label>
        <p
            v-if="selected && patientPackage.discountConfirmed === false"
            class="col-span-full text-sm text-muted-foreground"
        >
            Este paquete se cobra a tarifa individual por sesión realizada.
        </p>
        <InputError class="col-span-full" :message="error" />
    </fieldset>
</template>
