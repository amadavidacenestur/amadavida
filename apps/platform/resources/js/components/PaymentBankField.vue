<script setup lang="ts">
import { Landmark } from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

const props = defineProps<{
    id: string;
    error?: string;
    fieldClass?: string;
}>();
const bank = defineModel<string>({ required: true });

// Catastro público de la Superintendencia de Bancos, diciembre de 2026.
const banks = [
    'Banco Amazonas',
    'Banco Atlántida',
    'Banco Bolivariano',
    'Banco Capital',
    'Banco Coopnacional',
    'Banco de Desarrollo del Ecuador',
    'Banco de Loja',
    'Banco de Machala',
    'Banco del Austro',
    'Banco del Litoral',
    'Banco del Pacífico',
    'Banco Delbank',
    'Banco Diners Club del Ecuador',
    'Banco General Rumiñahui',
    'Banco Guayaquil',
    'Banco Internacional',
    'Banco Manabí',
    'Banco Pichincha',
    'Banco ProCredit',
    'Banco Solidario',
    'Banco Sudamericano',
    'Banco VisionFund Ecuador',
    'BanEcuador',
    'BIESS',
    'Citibank Ecuador',
    'Codesarrollo',
    'Corporación Financiera Nacional',
    'Produbanco',
    'PayPal',
];
const other = ref(false);
const selection = computed(() =>
    other.value || (bank.value && !banks.includes(bank.value))
        ? '__other'
        : bank.value,
);

function choose(value: unknown) {
    if (typeof value !== 'string') return;
    bank.value = value === '__other' ? '' : value;
    other.value = value === '__other';
}
</script>

<template>
    <div class="grid gap-1.5">
        <Label :for="props.id">Banco o medio de pago</Label>
        <Select :model-value="selection" @update:model-value="choose">
            <SelectTrigger
                :id="props.id"
                :class="['w-full justify-start', fieldClass]"
            >
                <Landmark
                    class="size-4 shrink-0 text-muted-foreground"
                    aria-hidden="true"
                />
                <SelectValue
                    class="flex-1 text-left"
                    placeholder="Selecciona una opción"
                />
            </SelectTrigger>
            <SelectContent>
                <SelectItem
                    v-for="option in banks"
                    :key="option"
                    :value="option"
                    >{{ option }}</SelectItem
                >
                <SelectItem value="__other">Otro</SelectItem>
            </SelectContent>
        </Select>
        <template v-if="selection === '__other'">
            <Label :for="props.id + '-other'">Nombre del banco o medio</Label>
            <Input
                :id="props.id + '-other'"
                v-model="bank"
                maxlength="120"
                :class="fieldClass"
            />
        </template>
        <a
            v-if="bank === 'PayPal'"
            href="https://www.paypal.me/amadavida98"
            target="_blank"
            rel="noopener noreferrer"
            class="w-fit text-sm text-primary underline"
        >
            Abrir PayPal.Me de Amada Vida
        </a>
        <InputError :message="error" />
    </div>
</template>
