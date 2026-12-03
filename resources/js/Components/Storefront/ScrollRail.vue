<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { useLocale } from '@/Composables/useLocale';

/**
 * Native horizontal scroller (scroll-snap, touch/trackpad friendly, no slider library). It renders no controls:
 * the section heading shows the arrows (his rule: arrows sit in the header, never on top of cards) through the
 * exposed `prev` / `next` / `atStart` / `atEnd` / `overflowing`. RTL-aware.
 */
defineProps<{ label: string }>();
const track = ref<HTMLElement | null>(null);
const { isRtl } = useLocale();

const atStart = ref(true);
const atEnd = ref(true);
const overflowing = ref(false);

function measure(): void {
    const el = track.value;
    if (!el) return;
    // In RTL scrollLeft runs from 0 towards negative values.
    const offset = Math.abs(el.scrollLeft);
    overflowing.value = el.scrollWidth - el.clientWidth > 2;
    atStart.value = offset < 2;
    atEnd.value = offset + el.clientWidth >= el.scrollWidth - 2;
}

function scroll(direction: 1 | -1): void {
    const el = track.value;
    if (!el) return;
    const amount = el.clientWidth * 0.85 * direction;
    el.scrollBy({ left: isRtl.value ? -amount : amount, behavior: 'smooth' });
}
const prev = () => scroll(-1);
const next = () => scroll(1);

let observer: ResizeObserver | undefined;
onMounted(() => {
    measure();
    if (typeof ResizeObserver !== 'undefined' && track.value) {
        observer = new ResizeObserver(measure);
        observer.observe(track.value);
    }
});
onBeforeUnmount(() => observer?.disconnect());

defineExpose({ prev, next, atStart, atEnd, overflowing });
</script>

<template>
    <div
        ref="track"
        class="-mx-5 flex snap-x snap-mandatory overflow-x-auto scroll-smooth px-5 pb-2 [scrollbar-width:none] lg:-mx-6 lg:px-6 [&::-webkit-scrollbar]:hidden"
        role="region"
        :aria-label="label"
        tabindex="0"
        @scroll.passive="measure"
    >
        <slot />
    </div>
</template>
