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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Sheet, SheetTrigger } from '@/components/ui/sheet';
import { describeCompactDate } from '@/lib/localDate';
import { extendCarePackage, storeCarePackage } from '@/routes/clinicalRecords';

export type CarePackageSummary = {
    id: number;
    sessions: number;
    completedSessions: number;
    price: string;
    assignedOn: string;
    expiresOn: string | null;
    expired: boolean;
    paid: boolean;
    usedSessions: number;
};

const props = defineProps<{
    patientId: number;
    packages: CarePackageSummary[];
}>();
const open = ref(false);
const hasActivePackage = computed(() =>
    props.packages.some(
        (entry) => !entry.expired && entry.completedSessions < entry.sessions,
    ),
);
const form = useForm({ sessions: '', price: '', validity_months: '' });
const validity = ref('3');
const extending = ref<CarePackageSummary | null>(null);
const extension = useForm({ months: '', reason: '' });

function extend() {
    if (!extending.value) return;
    extension.patch(
        extendCarePackage.url({
            patient: props.patientId,
            carePackage: extending.value.id,
        }),
        {
            preserveScroll: true,
            onSuccess: () => {
                extension.resetAndClearErrors();
                extending.value = null;
            },
        },
    );
}

function save() {
    form.transform((data) => ({
        ...data,
        validity_months:
            validity.value === 'custom' ? data.validity_months : validity.value,
    })).post(storeCarePackage.url(props.patientId), {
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
                        <div class="grid gap-2">
                            <Label for="care-package-validity">Vigencia</Label>
                            <Select v-model="validity">
                                <SelectTrigger
                                    id="care-package-validity"
                                    class="w-full"
                                    ><SelectValue
                                /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="months in [1, 3, 6, 9, 12]"
                                        :key="months"
                                        :value="String(months)"
                                    >
                                        {{ months }}
                                        {{ months === 1 ? 'mes' : 'meses' }}
                                    </SelectItem>
                                    <SelectItem value="custom"
                                        >Personalizada</SelectItem
                                    >
                                </SelectContent>
                            </Select>
                            <template v-if="validity === 'custom'">
                                <Label for="care-package-custom-months"
                                    >Número de meses</Label
                                >
                                <Input
                                    id="care-package-custom-months"
                                    v-model="form.validity_months"
                                    inputmode="numeric"
                                />
                            </template>
                            <InputError
                                :message="form.errors.validity_months"
                            />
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
                        entry.expired
                            ? 'Vencido'
                            : entry.completedSessions >= entry.sessions
                              ? 'Consumido'
                              : 'En curso'
                    }}</Badge>
                    <span
                        >{{ entry.completedSessions }} de
                        {{ entry.sessions }} completadas</span
                    >
                    <span v-if="entry.expired"
                        >{{ entry.usedSessions }} sesiones usadas</span
                    >
                    <span v-if="entry.expiresOn"
                        >Vence el
                        {{ describeCompactDate(entry.expiresOn) }}</span
                    >
                    <Button
                        v-if="
                            entry.expiresOn &&
                            !entry.expired &&
                            entry.completedSessions < entry.sessions
                        "
                        type="button"
                        variant="outline"
                        @click="
                            extension.resetAndClearErrors();
                            extending = entry;
                        "
                        >Extender vigencia</Button
                    >
                    <Badge :variant="entry.paid ? 'default' : 'secondary'">
                        {{ entry.paid ? 'Paquete pagado' : 'Paquete asignado' }}
                    </Badge>
                    <span>USD {{ entry.price }}</span>
                </div>
            </li>
        </ul>
        <Sheet
            :open="Boolean(extending)"
            @update:open="
                (value) => {
                    if (!value) extending = null;
                }
            "
        >
            <PaymentSheetContent
                title="Extender vigencia"
                :description="
                    extending?.expiresOn
                        ? `Vencimiento actual · ${describeCompactDate(extending.expiresOn)}`
                        : ''
                "
            >
                <form novalidate class="grid gap-4" @submit.prevent="extend">
                    <div class="grid gap-2">
                        <Label for="care-package-extension-months"
                            >Meses adicionales</Label
                        >
                        <Input
                            id="care-package-extension-months"
                            v-model="extension.months"
                            inputmode="numeric"
                        />
                        <InputError :message="extension.errors.months" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="care-package-extension-reason"
                            >Motivo de la prórroga</Label
                        >
                        <textarea
                            id="care-package-extension-reason"
                            v-model="extension.reason"
                            rows="3"
                            class="rounded-md border border-input bg-background p-3 text-sm"
                        />
                        <InputError :message="extension.errors.reason" />
                    </div>
                    <Button
                        type="submit"
                        class="min-h-11"
                        :disabled="extension.processing"
                        >Confirmar prórroga</Button
                    >
                </form>
            </PaymentSheetContent>
        </Sheet>
    </section>
</template>
