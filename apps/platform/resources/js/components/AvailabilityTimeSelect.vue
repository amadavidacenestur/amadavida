<script setup lang="ts">
import { computed } from 'vue';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

defineOptions({ inheritAttrs: false });

const time = defineModel<string>({ required: true });
const quarterHours = Array.from({ length: 96 }, (_, index) => {
    const hours = String(Math.floor(index / 4)).padStart(2, '0');
    const minutes = String((index % 4) * 15).padStart(2, '0');
    return `${hours}:${minutes}`;
});

const options = computed(() => {
    if (time.value && !quarterHours.includes(time.value)) {
        return [...quarterHours, time.value].sort();
    }

    return quarterHours;
});
</script>

<template>
    <Select
        :model-value="time"
        required
        @update:model-value="time = String($event ?? '')"
    >
        <SelectTrigger v-bind="$attrs" class="w-28">
            <SelectValue placeholder="Elegir hora" />
        </SelectTrigger>
        <SelectContent class="max-h-64">
            <SelectItem v-for="option in options" :key="option" :value="option">
                {{ option }}
            </SelectItem>
        </SelectContent>
    </Select>
</template>
