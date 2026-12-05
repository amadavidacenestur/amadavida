<script setup lang="ts">
import { Download, FileText, Upload } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { signed, template } from '@/routes/consents';

const props = defineProps<{
    id: number;
    delivered: boolean;
    professional: boolean;
    iconsOnly?: boolean;
}>();
const emit = defineEmits<{ upload: [] }>();
const actions = computed(() =>
    [
        {
            label: 'Descargar formulario',
            icon: Download,
            href: template.url(props.id),
            visible: true,
        },
        {
            label: 'Descargar PDF firmado',
            icon: FileText,
            href: signed.url(props.id),
            visible: props.delivered,
        },
        {
            label: 'Entregar PDF firmado',
            icon: Upload,
            href: null,
            visible: !props.delivered && !props.professional,
        },
    ].filter((item) => item.visible),
);
</script>

<template>
    <TooltipProvider v-if="iconsOnly">
        <div class="flex flex-wrap justify-end gap-1">
            <Tooltip v-for="item in actions" :key="item.label">
                <TooltipTrigger as-child>
                    <Button
                        type="button"
                        size="icon"
                        variant="outline"
                        :as-child="Boolean(item.href)"
                        :aria-label="item.label"
                        @click.stop="!item.href && emit('upload')"
                    >
                        <a
                            v-if="item.href"
                            :href="item.href"
                            :aria-label="item.label"
                            ><component :is="item.icon" aria-hidden="true"
                        /></a>
                        <component :is="item.icon" v-else aria-hidden="true" />
                    </Button>
                </TooltipTrigger>
                <TooltipContent>{{ item.label }}</TooltipContent>
            </Tooltip>
        </div>
    </TooltipProvider>
    <div v-else class="grid gap-2 sm:flex sm:flex-wrap">
        <Button
            v-for="item in actions"
            :key="item.label"
            type="button"
            class="min-h-11"
            variant="outline"
            :as-child="Boolean(item.href)"
            @click="!item.href && emit('upload')"
        >
            <a v-if="item.href" :href="item.href"
                ><component :is="item.icon" aria-hidden="true" />{{
                    item.label
                }}</a
            >
            <template v-else
                ><component :is="item.icon" aria-hidden="true" />{{
                    item.label
                }}</template
            >
        </Button>
    </div>
</template>
