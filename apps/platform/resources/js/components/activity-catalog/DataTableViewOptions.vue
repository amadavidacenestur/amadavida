<script setup lang="ts">
import { Columns3 } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

defineProps<{ options: { id: string; label: string; visible: boolean }[] }>();
const emit = defineEmits<{ toggle: [id: string, visible: boolean] }>();
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <Button variant="outline"
                ><Columns3 aria-hidden="true" /> Columnas</Button
            >
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end">
            <DropdownMenuCheckboxItem
                v-for="option in options"
                :key="option.id"
                :model-value="option.visible"
                @update:model-value="emit('toggle', option.id, $event === true)"
            >
                {{ option.label }}
            </DropdownMenuCheckboxItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
