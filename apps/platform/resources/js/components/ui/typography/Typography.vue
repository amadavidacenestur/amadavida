<template>
    <div class="typography min-w-0 text-base leading-7 wrap-anywhere text-foreground">
        <slot />
    </div>
</template>

<style scoped>
@reference "../../../../css/app.css";

.typography :deep(:is(h1, h2, h3, h4, h5, h6)) {
    @apply mt-6 scroll-m-20 leading-tight font-semibold tracking-tight;
}

.typography :deep(h1) {
    @apply text-2xl font-bold text-balance;
}

.typography :deep(h2) {
    @apply border-b pb-2 text-xl;
}

.typography :deep(h3) {
    @apply text-lg;
}

.typography :deep(p:not(:first-child)) {
    @apply mt-4;
}

.typography :deep(ul),
.typography :deep(ol) {
    @apply my-4 ms-6;
}

.typography :deep(ul) {
    @apply list-disc;
}

.typography :deep(ol) {
    @apply list-decimal;
}

.typography :deep(li + li) {
    @apply mt-2;
}

.typography :deep(li > :is(ul, ol)) {
    @apply my-2;
}

.typography :deep(blockquote) {
    @apply my-4 border-s-2 ps-4 italic;
}

.typography :deep(code) {
    @apply rounded bg-muted px-1 py-0.5 font-mono text-sm;
}

.typography :deep(pre) {
    @apply my-4 overflow-x-auto rounded-md bg-muted p-3;
}

.typography :deep(pre code) {
    @apply p-0;
}

.typography :deep(hr) {
    @apply my-6 border-border;
}

.typography :deep(.tiptap > :first-child) {
    @apply mt-0;
}
</style>
