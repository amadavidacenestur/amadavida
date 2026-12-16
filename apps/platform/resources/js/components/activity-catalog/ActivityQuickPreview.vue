<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';
import ActivityRichText from '@/components/ActivityRichText.vue';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { preview } from '@/routes/therapeuticActivityCatalog';

const props = defineProps<{ activityId: number }>();
type Preview = {
    objective: string | null;
    clinicalInstructions: string | null;
    patientInstructions: string;
    contraindications: string | null;
};
const content = ref<Preview>();
const failed = ref(false);
const abort = new AbortController();

async function load() {
    failed.value = false;
    try {
        const response = await fetch(preview.url(props.activityId), {
            headers: { Accept: 'application/json' },
            signal: abort.signal,
        });
        if (!response.ok) throw new Error('Preview unavailable');
        content.value = await response.json();
    } catch {
        if (!abort.signal.aborted) failed.value = true;
    }
}
onMounted(load);
onUnmounted(() => abort.abort());
</script>

<template>
    <div class="grid max-w-4xl gap-3 p-4 text-sm">
        <template v-if="content">
            <div v-if="content.objective">
                <p class="font-semibold">Objetivo clínico</p>
                <p class="whitespace-pre-wrap">{{ content.objective }}</p>
            </div>
            <Tabs
                :default-value="
                    content.clinicalInstructions ? 'clinical' : 'patient'
                "
                class="grid gap-3"
            >
                <TabsList aria-label="Vista rápida de la actividad">
                    <TabsTrigger
                        v-if="content.clinicalInstructions"
                        value="clinical"
                        >Guía clínica</TabsTrigger
                    >
                    <TabsTrigger value="patient"
                        >Instrucciones para el paciente</TabsTrigger
                    >
                    <TabsTrigger
                        v-if="content.contraindications"
                        value="precautions"
                        >Contraindicaciones</TabsTrigger
                    >
                </TabsList>
                <TabsContent
                    v-if="content.clinicalInstructions"
                    value="clinical"
                >
                    <ActivityRichText
                        :model-value="content.clinicalInstructions"
                        label="Guía clínica"
                        readonly
                    />
                </TabsContent>
                <TabsContent value="patient">
                    <ActivityRichText
                        :model-value="content.patientInstructions"
                        label="Instrucciones para el paciente"
                        readonly
                    />
                </TabsContent>
                <TabsContent
                    v-if="content.contraindications"
                    value="precautions"
                >
                    <p class="whitespace-pre-wrap">
                        {{ content.contraindications }}
                    </p>
                </TabsContent>
            </Tabs>
        </template>
        <div v-else-if="failed" class="flex flex-wrap items-center gap-2">
            <p>No se pudo cargar la vista rápida.</p>
            <Button variant="outline" @click="load">Reintentar</Button>
        </div>
        <Skeleton
            v-else
            class="h-16 w-full"
            aria-label="Cargando vista rápida"
        />
    </div>
</template>
