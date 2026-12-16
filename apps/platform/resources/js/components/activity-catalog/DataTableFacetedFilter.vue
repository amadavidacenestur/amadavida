<script setup lang="ts">
import { Check, ChevronDown } from '@lucide/vue';
import {
    CommandContent,
    CommandEmpty,
    CommandInput,
    CommandItem,
    CommandItemIndicator,
    Command,
    CommandList,
} from '@/components/ui/command';
import { Button } from '@/components/ui/button';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';

defineProps<{
    label: string;
    options: Record<string, string>;
    counts: Map<string, number>;
}>();
const value = defineModel<string[]>({ required: true });
</script>

<template>
    <Popover>
        <PopoverTrigger as-child>
            <Button type="button" variant="outline">
                {{ label }}
                <span
                    v-if="value.length"
                    class="rounded-full bg-secondary px-1.5 text-xs"
                    >{{ value.length }}</span
                >
                <ChevronDown aria-hidden="true" />
            </Button>
        </PopoverTrigger>
        <PopoverContent align="start" :side-offset="4">
            <Command
                v-model="value"
                open
                multiple
                :reset-search-term-on-select="false"
            >
                <CommandInput
                    :aria-label="`Buscar opción de ${label.toLowerCase()}`"
                    placeholder="Buscar opción…"
                    class="mb-1 h-9 w-full rounded-md border bg-background px-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
                />
                <CommandContent position="inline">
                    <CommandList class="max-h-60 overflow-y-auto">
                        <CommandEmpty class="p-2 text-sm text-muted-foreground"
                            >Sin coincidencias</CommandEmpty
                        >
                        <CommandItem
                            v-for="(name, key) in options"
                            :key="key"
                            :value="String(key)"
                            :text-value="name"
                            class="grid cursor-default grid-cols-[1rem_minmax(0,1fr)_auto] items-center gap-2 rounded-sm px-2 py-2 text-sm outline-none data-[highlighted]:bg-accent"
                        >
                            <span
                                ><CommandItemIndicator
                                    ><Check
                                        class="size-4" /></CommandItemIndicator
                            ></span>
                            <span>{{ name }}</span>
                            <span
                                class="font-mono text-xs text-muted-foreground"
                                >{{ counts.get(String(key)) ?? 0 }}</span
                            >
                        </CommandItem>
                    </CommandList>
                </CommandContent>
            </Command>
        </PopoverContent>
    </Popover>
</template>
