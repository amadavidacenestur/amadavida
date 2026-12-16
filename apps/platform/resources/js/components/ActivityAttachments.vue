<script setup lang="ts">
import { Download, FileText, X } from '@lucide/vue';
import {
    Attachment,
    AttachmentAction,
    AttachmentActions,
    AttachmentContent,
    AttachmentDescription,
    AttachmentMedia,
    AttachmentTitle,
} from '@/components/ui/attachment';

defineProps<{
    entries: { name: string; description?: string; href?: string }[];
    removable?: boolean;
    busy?: boolean;
}>();
const emit = defineEmits<{ remove: [index: number] }>();
</script>

<template>
    <ul v-if="entries.length" class="grid min-w-0 gap-2">
        <li v-for="(entry, index) in entries" :key="index" class="min-w-0">
            <Attachment
                class="w-full flex-nowrap"
                :state="busy ? 'uploading' : removable ? 'idle' : 'done'"
            >
                <AttachmentMedia
                    ><FileText aria-hidden="true"
                /></AttachmentMedia>
                <AttachmentContent>
                    <AttachmentTitle :title="entry.name">{{
                        entry.name
                    }}</AttachmentTitle>
                    <AttachmentDescription v-if="entry.description">{{
                        entry.description
                    }}</AttachmentDescription>
                </AttachmentContent>
                <AttachmentActions v-if="entry.href || removable">
                    <AttachmentAction v-if="entry.href" as-child>
                        <a
                            :href="entry.href"
                            :aria-label="`Descargar ${entry.name}`"
                            :title="`Descargar ${entry.name}`"
                        >
                            <Download aria-hidden="true" />
                        </a>
                    </AttachmentAction>
                    <AttachmentAction
                        v-else
                        type="button"
                        :disabled="busy"
                        :aria-label="`Quitar ${entry.name}`"
                        @click="emit('remove', index)"
                    >
                        <X aria-hidden="true" />
                    </AttachmentAction>
                </AttachmentActions>
            </Attachment>
        </li>
    </ul>
</template>
