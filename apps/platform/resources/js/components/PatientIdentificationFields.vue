<script setup lang="ts">
import DateFilterPicker from '@/components/DateFilterPicker.vue';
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

defineProps<{
    fields: Record<string, string>;
    options: Record<string, string[]>;
    errors: Record<string, string | undefined>;
}>();
const values = defineModel<Record<string, string>>({ required: true });
</script>

<template>
    <div class="grid gap-4 sm:grid-cols-2">
        <div
            v-for="(label, field) in fields"
            :key="field"
            class="grid content-start gap-2"
        >
            <Label :for="`identification-${field}`"
                >{{ label
                }}{{
                    field === 'identity_number' ? ' (obligatoria)' : ''
                }}</Label
            >
            <DateFilterPicker
                v-if="field === 'birth_date'"
                v-model="values[field]"
                trigger-id="identification-birth_date"
                :label="label"
                :title="label"
                placeholder="Seleccionar fecha"
                trigger-class="md:w-full"
                :show-label="false"
                jump-to-month
                disable-future
            />
            <Select
                v-else-if="options[field]"
                :model-value="values[field] || undefined"
                @update:model-value="
                    values[field] =
                        $event === '__none' ? '' : String($event ?? '')
                "
            >
                <SelectTrigger
                    :id="`identification-${field}`"
                    class="h-9 w-full bg-transparent shadow-xs"
                >
                    <SelectValue placeholder="Seleccionar" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="__none">Sin registrar</SelectItem>
                    <SelectItem
                        v-for="option in options[field]"
                        :key="option"
                        :value="option"
                        >{{ option }}</SelectItem
                    >
                </SelectContent>
            </Select>
            <Input
                v-else
                :id="`identification-${field}`"
                v-model="values[field]"
                :inputmode="field === 'identity_number' ? 'numeric' : undefined"
                :maxlength="field === 'identity_number' ? 10 : 255"
            />
            <InputError :message="errors[`identification.${field}`]" />
        </div>
    </div>
</template>
