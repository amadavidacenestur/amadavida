import { useMediaQuery, useMounted } from '@vueuse/core';
import { computed } from 'vue';

export function useMobileViewport() {
    const mounted = useMounted();
    const matches = useMediaQuery('(width < 48rem)');

    // The server and the first client render use the same layout.
    return computed(() => mounted.value && matches.value);
}
