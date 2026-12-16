<script setup lang="ts">
import { Markdown } from '@tiptap/markdown';
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import { Bold, Italic, List, ListOrdered } from '@lucide/vue';
import { computed, watch } from 'vue';
import { Button } from '@/components/ui/button';
import Typography from '@/components/ui/typography/Typography.vue';

const props = defineProps<{ label: string; readonly?: boolean }>();
const value = defineModel<string>({ required: true });
const prefix = '[markdown-v1]\n';
const normalizedValue = computed(() => value.value.replace(/\r\n?/g, '\n'));
const markdown = computed(() =>
    normalizedValue.value.startsWith(prefix)
        ? normalizedValue.value.slice(prefix.length)
        : null,
);

function setContent() {
    const instance = editor.value;
    if (!instance) return;
    if (markdown.value !== null) {
        instance.commands.setContent(markdown.value, {
            contentType: 'markdown',
            emitUpdate: false,
        });
    } else {
        instance.commands.setContent(
            {
                type: 'doc',
                content: normalizedValue.value.split('\n').map((line) => ({
                    type: 'paragraph',
                    content: line ? [{ type: 'text', text: line }] : [],
                })),
            },
            { emitUpdate: false },
        );
    }
}

const editor = useEditor({
    extensions: [StarterKit.configure({ link: false }), Markdown],
    editable: !props.readonly,
    editorProps: {
        attributes: {
            role: props.readonly ? 'document' : 'textbox',
            'aria-label': props.label,
            'aria-multiline': props.readonly ? 'false' : 'true',
        },
    },
    onUpdate: ({ editor: instance }) => {
        value.value = instance.isEmpty ? '' : prefix + instance.getMarkdown();
    },
});

watch(editor, setContent);
watch(normalizedValue, (content) => {
    const instance = editor.value;
    if (
        instance &&
        content !== (instance.isEmpty ? '' : prefix + instance.getMarkdown())
    ) {
        setContent();
    }
});

const formats = [
    { name: 'bold', title: 'Negrita', icon: Bold, command: 'toggleBold' },
    { name: 'italic', title: 'Cursiva', icon: Italic, command: 'toggleItalic' },
    {
        name: 'bulletList',
        title: 'Lista con viñetas',
        icon: List,
        command: 'toggleBulletList',
    },
    {
        name: 'orderedList',
        title: 'Lista numerada',
        icon: ListOrdered,
        command: 'toggleOrderedList',
    },
] as const;
</script>

<template>
    <div
        :class="
            readonly
                ? ''
                : 'rounded-md border border-input bg-background focus-within:ring-2 focus-within:ring-ring'
        "
    >
        <div
            v-if="!readonly"
            class="flex flex-wrap gap-1 border-b p-2"
            role="group"
            aria-label="Formato del texto"
        >
            <Button
                v-for="format in formats"
                :key="format.name"
                type="button"
                size="icon"
                :variant="editor?.isActive(format.name) ? 'secondary' : 'ghost'"
                :aria-label="format.title"
                :aria-pressed="editor?.isActive(format.name) ?? false"
                :title="format.title"
                @mousedown.prevent
                @click="editor?.chain().focus()[format.command]().run()"
                ><component :is="format.icon" aria-hidden="true"
            /></Button>
        </div>
        <Typography>
            <EditorContent
                :editor="editor"
                class="[&_.tiptap]:outline-none"
                :class="
                    readonly
                        ? undefined
                        : '[&_.tiptap]:min-h-40 [&_.tiptap]:p-3'
                "
            />
            <p v-if="readonly && !editor" class="whitespace-pre-wrap">
                {{
                    value.startsWith(prefix)
                        ? value.slice(prefix.length)
                        : value
                }}
            </p>
        </Typography>
    </div>
</template>
