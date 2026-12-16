<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import DateFilterPicker from '@/components/DateFilterPicker.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';

const props = defineProps<{
    saveUrl: string;
    hideHeading?: boolean;
    intakeReason?: string | null;
    section: { id: string; title: string; fields: Record<string, string> };
    savedFields: Record<string, string | null>;
}>();
const emit = defineEmits<{ saved: [] }>();
const form = useForm({
    fields: Object.fromEntries(
        Object.keys(props.section.fields).map((field) => [
            field,
            props.savedFields[field] ?? '',
        ]),
    ),
});

function save() {
    form.put(props.saveUrl, {
        preserveScroll: true,
        onSuccess: () => {
            form.defaults();
            emit('saved');
        },
    });
}
</script>

<template>
    <section
        class="grid min-w-0 gap-4"
        :aria-labelledby="
            hideHeading ? undefined : `clinical-section-${section.id}`
        "
    >
        <h2
            v-if="!hideHeading"
            :id="`clinical-section-${section.id}`"
            class="text-xl font-semibold"
        >
            {{ section.title }}
        </h2>
        <div
            v-if="section.id === 'history' && intakeReason"
            class="grid gap-1 rounded-md bg-muted p-4"
        >
            <h3 class="text-sm font-semibold">
                Motivo informado por el solicitante
            </h3>
            <p class="text-sm wrap-anywhere whitespace-pre-wrap">
                {{ intakeReason }}
            </p>
        </div>
        <form novalidate class="grid gap-5" @submit.prevent="save">
            <div
                class="grid gap-4"
                :class="{ 'sm:grid-cols-2': section.id === 'identification' }"
            >
                <div
                    v-for="(label, field) in section.fields"
                    :key="field"
                    class="grid content-start gap-2"
                >
                    <Label :for="`clinical-${field}`"
                        >{{ label
                        }}{{
                            field === 'reason' || field === 'evaluation_date'
                                ? ' (obligatorio)'
                                : ''
                        }}</Label
                    >
                    <DateFilterPicker
                        v-if="field === 'evaluation_date'"
                        v-model="form.fields[field]"
                        :trigger-id="`clinical-${field}`"
                        :label="label"
                        :title="label"
                        placeholder="Seleccionar fecha"
                        trigger-class="md:w-full"
                        :show-label="false"
                        disable-future
                    />
                    <textarea
                        v-else
                        :id="`clinical-${field}`"
                        v-model="form.fields[field]"
                        rows="3"
                        class="rounded-md border border-input bg-background p-3 text-sm"
                    />
                    <InputError :message="form.errors[`fields.${field}`]" />
                </div>
            </div>
            <Button
                type="submit"
                class="min-h-11 w-full sm:w-fit"
                :disabled="form.processing || !form.isDirty"
                >Guardar sección</Button
            >
        </form>
    </section>
</template>
