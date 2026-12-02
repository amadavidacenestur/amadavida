<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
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
import { createClient } from '@/routes/intake';

const props = defineProps<{
    intake: { id: number; name: string; email: string };
    fromList?: boolean;
}>();
const open = defineModel<boolean>('open', { required: true });
const isMobile = useMobileViewport();
const form = useForm<{ profile?: string }>({});

function confirm() {
    form.post(
        createClient.url(props.intake.id, {
            query: props.fromList ? { from: 'intake-list' } : {},
        }),
        {
            preserveScroll: true,
            onSuccess: () => {
                open.value = false;
            },
        },
    );
}
</script>

<template>
    <component :is="isMobile ? Sheet : Dialog" v-model:open="open">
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
                <component :is="isMobile ? SheetTitle : DialogTitle"
                    >Crear cuenta de cliente</component
                >
                <component
                    :is="isMobile ? SheetDescription : DialogDescription"
                >
                    Se creará una cuenta para
                    <strong>{{ intake.name }}</strong> y se enviará una
                    invitación a
                    <strong class="wrap-anywhere">{{ intake.email }}</strong>.
                </component>
            </component>
            <form novalidate class="grid gap-3" @submit.prevent="confirm">
                <InputError :message="form.errors.profile" />
                <div class="grid gap-2 md:flex md:justify-end">
                    <Button
                        type="button"
                        variant="outline"
                        class="min-h-11"
                        :disabled="form.processing"
                        @click="open = false"
                        >Cancelar</Button
                    >
                    <Button
                        type="submit"
                        class="min-h-11"
                        :disabled="form.processing"
                        >Confirmar creación</Button
                    >
                </div>
            </form>
        </component>
    </component>
</template>
