<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { useMobileViewport } from '@/composables/useMobileViewport';

import type { ManagementConfirmationDetails } from '@/composables/useManagementConfirmation';

defineProps<{ action: ManagementConfirmationDetails | null }>();
const emit = defineEmits<{ confirm: []; cancel: [] }>();
const isMobile = useMobileViewport();
</script>

<template>
    <component
        :is="isMobile ? Sheet : Dialog"
        :open="Boolean(action)"
        @update:open="
            (open: boolean) => {
                if (!open) emit('cancel');
            }
        "
    >
        <component
            :is="isMobile ? SheetContent : DialogContent"
            v-bind="isMobile ? { side: 'bottom' } : {}"
            :class="
                isMobile
                    ? 'max-h-[85dvh] overflow-y-auto rounded-t-xl p-4 pb-[max(1rem,env(safe-area-inset-bottom))]'
                    : ''
            "
        >
            <component
                :is="isMobile ? SheetHeader : DialogHeader"
                class="p-0 pr-6"
            >
                <component :is="isMobile ? SheetTitle : DialogTitle">{{
                    action?.title
                }}</component>
                <component
                    :is="isMobile ? SheetDescription : DialogDescription"
                    >{{ action?.description }}</component
                >
            </component>
            <dl
                v-if="action?.details?.length"
                class="grid gap-3 border-y py-3 text-sm"
            >
                <div v-for="detail in action.details" :key="detail.label">
                    <dt class="text-muted-foreground">{{ detail.label }}</dt>
                    <dd class="font-medium wrap-anywhere">
                        {{ detail.value }}
                    </dd>
                </div>
            </dl>
            <div class="grid gap-2 md:flex md:justify-end">
                <Button
                    type="button"
                    variant="outline"
                    class="min-h-11"
                    @click="emit('cancel')"
                    >Cancelar</Button
                >
                <Button
                    type="button"
                    class="min-h-11"
                    @click="emit('confirm')"
                    >{{ action?.confirmLabel ?? 'Confirmar cambio' }}</Button
                >
            </div>
        </component>
    </component>
</template>
