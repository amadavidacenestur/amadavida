<script setup lang="ts">
import { computed } from 'vue';
import ActivityAttachments from '@/components/ActivityAttachments.vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const props = defineProps<{
    id: string;
    label: string;
    errors: Record<string, string | undefined>;
    busy?: boolean;
}>();
const files = defineModel<File[]>({ required: true });
const entries = computed(() =>
    files.value.map((file, index) => ({
        name: file.name,
        description: props.errors[`attachments.${index}`],
    })),
);

function addFiles(event: Event) {
    if (!(event.target instanceof HTMLInputElement)) return;
    files.value = [...files.value, ...Array.from(event.target.files ?? [])];
    event.target.value = '';
}

function removeFile(index: number) {
    files.value = files.value.filter((_, position) => index !== position);
}
</script>

<template>
    <div class="grid gap-2">
        <Label :for="id">{{ label }}</Label>
        <Input
            :id="id"
            type="file"
            multiple
            accept=".pdf,.jpg,.jpeg,.png,.webp,.docx,.xlsx,.txt"
            :disabled="busy"
            @change="addFiles"
        />
        <p class="text-xs text-muted-foreground">
            Hasta 5 archivos de 5 MB cada uno. PDF, imágenes, DOCX, XLSX o TXT.
        </p>
        <InputError :message="errors.attachments" />
        <ActivityAttachments
            :entries="entries"
            :busy="busy"
            removable
            @remove="removeFile"
        />
    </div>
</template>
