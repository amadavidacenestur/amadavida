<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { PackagePlus } from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import PaymentSheetContent from '@/components/PaymentSheetContent.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Empty, EmptyDescription } from '@/components/ui/empty';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Sheet, SheetTrigger } from '@/components/ui/sheet';
import { describeCompactDate } from '@/lib/localDate';
import { storeCarePackage } from '@/routes/clinicalRecords';

export type CarePackageSummary = {
    id: number;
    sessions: number;
    completedSessions: number;
    price: string;
    assignedOn: string;
};

const props = defineProps<{
    patientId: number;
    packages: CarePackageSummary[];
}>();
const open = ref(false);
const hasActivePackage = computed(() =>
    props.packages.some((entry) => entry.completedSessions < entry.sessions),
);
const form = useForm({ sessions: '', price: '' });

function save() {
    form.post(storeCarePackage.url(props.patientId), {
        preserveScroll: true,
        onSuccess: () => {
            form.resetAndClearErrors();
            open.value = false;
        },
    });
}
</script>

<template>
    <section class="grid gap-3 border-t pt-5" aria-labelledby="care-packages">
        <div class="grid gap-2 sm:flex sm:items-center sm:justify-between">
            <h2 id="care-packages" class="text-lg font-semibold">
                Paquetes del plan de atención
            </h2>
            <Sheet v-model:open="open">
                <SheetTrigger as-child>
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="hasActivePackage"
                        class="min-h-11 w-full sm:w-auto"
                    >
                        <PackagePlus aria-hidden="true" /> Vincular paquete
                    </Button>
                </SheetTrigger>
                <PaymentSheetContent
                    title="Vincular paquete"
                    description="Indica las sesiones incluidas y el importe total acordado."
                >
                    <form novalidate class="grid gap-4" @submit.prevent="save">
                        <div class="grid gap-2">
                            <Label for="care-package-sessions"
                                >Sesiones incluidas</Label
                            >
                            <Input
                                id="care-package-sessions"
                                v-model="form.sessions"
                                inputmode="numeric"
                            />
                            <InputError :message="form.errors.sessions" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="care-package-price"
                                >Importe total (USD)</Label
                            >
                            <Input
                                id="care-package-price"
                                v-model="form.price"
                                inputmode="decimal"
                                @blur="
                                    form.price = form.price.replace(',', '.')
                                "
                            />
                            <InputError :message="form.errors.price" />
                        </div>
                        <Button
                            type="submit"
                            class="min-h-11"
                            :disabled="form.processing"
                            >Vincular paquete</Button
                        >
                    </form>
                </PaymentSheetContent>
            </Sheet>
        </div>
        <p v-if="hasActivePackage" class="text-sm text-muted-foreground">
            Podrás vincular otro paquete cuando terminen las sesiones del
            paquete actual.
        </p>
        <Empty v-if="!packages.length" class="border">
            <EmptyDescription
                >Todavía no hay paquetes vinculados.</EmptyDescription
            >
        </Empty>
        <ul v-else class="divide-y border-y">
            <li
                v-for="entry in packages"
                :key="entry.id"
                class="grid grid-cols-2 gap-2 py-3 text-sm"
            >
                <span>
                    <strong class="block"
                        >{{ entry.sessions }}
                        {{
                            entry.sessions === 1 ? 'sesión' : 'sesiones'
                        }}</strong
                    >
                    <time
                        :datetime="entry.assignedOn"
                        class="text-muted-foreground"
                        >{{ describeCompactDate(entry.assignedOn) }}</time
                    >
                </span>
                <div
                    class="grid justify-items-end gap-1 text-right tabular-nums"
                >
                    <Badge variant="outline">{{
                        entry.completedSessions >= entry.sessions
                            ? 'Consumido'
                            : 'En curso'
                    }}</Badge>
                    <span
                        >{{ entry.completedSessions }} de
                        {{ entry.sessions }} completadas</span
                    >
                    <span>USD {{ entry.price }}</span>
                </div>
            </li>
        </ul>
    </section>
</template>
