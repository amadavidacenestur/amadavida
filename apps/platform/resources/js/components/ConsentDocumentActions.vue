<script setup lang="ts">
import { Download, FileText } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { signed, template } from '@/routes/consents';

defineProps<{ id: number; delivered: boolean; professional: boolean }>();
const emit = defineEmits<{ upload: [] }>();
</script>

<template>
    <div class="grid gap-2 sm:flex sm:flex-wrap sm:justify-end">
        <Button as-child variant="outline" class="min-h-11">
            <a :href="template.url(id)" @click.stop
                ><Download aria-hidden="true" /> Formulario</a
            >
        </Button>
        <Button v-if="delivered" as-child variant="outline" class="min-h-11">
            <a :href="signed.url(id)" @click.stop
                ><FileText aria-hidden="true" /> PDF firmado</a
            >
        </Button>
        <Button
            v-else-if="!professional"
            class="min-h-11"
            @click.stop="emit('upload')"
            >Entregar PDF firmado</Button
        >
    </div>
</template>
