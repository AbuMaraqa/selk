<script setup lang="ts">
import { ref, watch } from 'vue';
import ResponsiveImage from '@/Components/Common/ResponsiveImage.vue';
import { useTrans } from '@/Composables/useTrans';
import type { Image } from '@/types';

/**
 * Product photos (spec 3.6): the whole photo on the ground well. md+: main image + thumbnails (active one in copper,
 * 200 ms crossfade). Phones: a swipeable scroll-snap strip with dots. A selected variant's image leads (parent).
 */
const props = defineProps<{ images: Image[]; name: string }>();
const { t } = useTrans();
const active = ref(0);
const track = ref<HTMLElement | null>(null);

watch(
    () => props.images,
    () => {
        active.value = 0;
        track.value?.scrollTo({ left: 0 });
    },
);

/** Phones: the dot follows the swiped photo (scrollLeft is negative in RTL). */
function onSwipe(): void {
    const el = track.value;
    if (el && el.clientWidth) active.value = Math.round(Math.abs(el.scrollLeft) / el.clientWidth);
}
</script>

<template>
    <div>
        <!-- Phones -->
        <div class="md:hidden">
            <div ref="track" class="flex snap-x snap-mandatory overflow-x-auto rounded-card bg-ground [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" @scroll.passive="onSwipe">
                <div v-for="(image, i) in images" :key="`${image.id}-${i}`" class="aspect-square w-full shrink-0 snap-center">
                    <ResponsiveImage :image="image" :alt="images.length > 1 ? t('storefront.image_n', { name, n: i + 1 }) : name" :priority="i === 0" sizes="100vw" img-class="size-full object-contain p-4" />
                </div>
                <div v-if="!images.length" class="aspect-square w-full">
                    <ResponsiveImage :image="null" img-class="size-full" />
                </div>
            </div>
            <div v-if="images.length > 1" class="mt-3 flex justify-center gap-1.5" aria-hidden="true">
                <span v-for="(image, i) in images" :key="`dot-${image.id}-${i}`" :class="['size-2 rounded-full transition-colors', i === active ? 'bg-copper' : 'bg-line']" />
            </div>
        </div>

        <!-- md+ -->
        <div class="hidden md:block">
            <div class="relative aspect-square overflow-hidden rounded-card bg-ground">
                <Transition enter-active-class="transition-opacity duration-200" enter-from-class="opacity-0" leave-active-class="transition-opacity duration-200 absolute inset-0" leave-to-class="opacity-0">
                    <div :key="`${images[active]?.id ?? 'none'}-${active}`" class="size-full">
                        <ResponsiveImage :image="images[active] ?? null" :alt="name" priority sizes="(min-width: 1024px) 600px, 100vw" img-class="size-full object-contain p-6" />
                    </div>
                </Transition>
            </div>
            <div v-if="images.length > 1" class="mt-4 flex gap-3 overflow-x-auto pb-1">
                <button
                    v-for="(image, i) in images"
                    :key="`${image.id}-${i}`"
                    type="button"
                    :class="['size-18 shrink-0 overflow-hidden rounded-media border-2 bg-ground transition-colors', i === active ? 'border-copper' : 'border-line hover:border-line-strong']"
                    :aria-label="t('storefront.image_n', { name, n: i + 1 })"
                    :aria-pressed="i === active"
                    @click="active = i"
                >
                    <ResponsiveImage :image="image" alt="" sizes="72px" img-class="size-full object-contain p-1.5" />
                </button>
            </div>
        </div>
    </div>
</template>
