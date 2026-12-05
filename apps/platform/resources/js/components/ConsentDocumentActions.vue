<script setup lang="ts">
import { FileSearch, Upload } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';

defineProps<{ delivered: boolean; professional: boolean }>();
const emit = defineEmits<{ preview: []; upload: [] }>();
</script>

<template>
    <TooltipProvider v-if="delivered || !professional">
        <div class="flex justify-end">
            <Tooltip v-if="delivered">
                <TooltipTrigger as-child>
                    <Button
                        type="button"
                        size="icon"
                        variant="outline"
                        aria-label="Ver documento firmado"
                        @click.stop="emit('preview')"
                    >
                        <FileSearch aria-hidden="true" />
                    </Button>
                </TooltipTrigger>
                <TooltipContent>Ver documento firmado</TooltipContent>
            </Tooltip>
            <Tooltip v-else>
                <TooltipTrigger as-child>
                    <Button
                        type="button"
                        size="icon"
                        variant="outline"
                        aria-label="Entregar PDF firmado"
                        @click.stop="emit('upload')"
                    >
                        <Upload aria-hidden="true" />
                    </Button>
                </TooltipTrigger>
                <TooltipContent>Entregar PDF firmado</TooltipContent>
            </Tooltip>
        </div>
    </TooltipProvider>
</template>
