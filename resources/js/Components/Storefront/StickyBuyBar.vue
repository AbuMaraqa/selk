<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue';
import { stickyBarVisible } from '@/Composables/useCountdown';

/**
 * Mobile-only buy bar (spec 3.6), shown once the main buy button scrolls out of view (IntersectionObserver on
 * `target`). For colour products it repeats the chosen colour (dot + name) above the price.
 */
const props = defineProps<{ target: HTMLElement | null; price: string | null; disabled: boolean; adding: boolean; label: string; option?: { name: string; color: string | null } | null }>();
const emit = defineEmits<{ add: [] }>();
const visible = ref(false);
let observer: IntersectionObserver | undefined;

// The parent's template ref may only be set after this component mounts, so follow it.
watch(
    () => props.target,
    (el) => {
        observer?.disconnect();
        if (!el || typeof IntersectionObserver === 'undefined') return;
        observer = new IntersectionObserver(([entry]) => {
            // Only once the button has scrolled *above* the viewport, not before the visitor reached it.
            visible.value = !entry.isIntersecting && entry.boundingClientRect.top < 0;
            stickyBarVisible.value = visible.value;
        });
        observer.observe(el);
    },
    { immediate: true, flush: 'post' },
);

onBeforeUnmount(() => {
    observer?.disconnect();
    stickyBarVisible.value = false;
});
</script>

<template>
    <Transition enter-from-class="translate-y-full" leave-to-class="translate-y-full" enter-active-class="transition duration-250 ease-selk" leave-active-class="transition duration-200">
        <div v-if="visible" class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-surface px-4 py-3 shadow-lift lg:hidden">
            <div class="flex items-center gap-3">
                <div class="shrink-0">
                    <p v-if="option" class="flex items-center gap-1.5 text-caption text-muted">
                        <span v-if="option.color" class="size-4 rounded-full border border-line-strong" :style="{ backgroundColor: option.color }" aria-hidden="true" />
                        {{ option.name }}
                    </p>
                    <p class="text-lg font-bold text-ink tabular-nums" dir="ltr">{{ price }}</p>
                </div>
                <button
                    type="button"
                    class="btn-primary h-12 flex-1 text-base shadow-none aria-disabled:cursor-progress"
                    :disabled="disabled"
                    :aria-disabled="adding || undefined"
                    :aria-busy="adding"
                    @click="!adding && emit('add')"
                >
                    <span v-if="adding" class="size-4 animate-spin rounded-full border-2 border-white border-e-transparent" aria-hidden="true" />
                    {{ label }}
                </button>
            </div>
        </div>
    </Transition>
</template>
