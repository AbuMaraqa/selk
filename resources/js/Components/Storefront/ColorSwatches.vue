<script setup lang="ts">
import { computed, nextTick, ref } from 'vue';
import { useLocale } from '@/Composables/useLocale';
import { useTrans } from '@/Composables/useTrans';
import type { Image } from '@/types';

/**
 * Colour picker for variable products (spec 3.6.1, his `.selk-enq` swatches): 36px dots in a radio group.
 * Fill: the term's hex → a zoomed crop of that colour's variant photo → a ground dot with the first letter.
 * Selecting the selected swatch again keeps it (no toggle-off). Keyboard per the APG radio group: roving
 * tabindex, Left/Right follow the visual order (mirrored in RTL), Up/Down the DOM order, Home/End.
 */
const props = defineProps<{
    attribute: { id: number; name: string; terms: { id: number; name: string; color: string | null }[] };
    variants: { term_ids: number[]; image: Image | null }[];
    selected: number | null;
    isAvailable: (termId: number) => boolean;
}>();
const emit = defineEmits<{ select: [termId: number] }>();

const { t } = useTrans();
const { isRtl } = useLocale();
const legendId = `color-legend-${props.attribute.id}`;
const hovered = ref<number | null>(null);
/** Ref arrays in v-for are not guaranteed in order: look the radios up in the group instead. */
const group = ref<HTMLElement | null>(null);

const nameOf = (id: number | null) => props.attribute.terms.find((term) => term.id === id)?.name ?? null;
const shown = computed(() => hovered.value ?? props.selected);
const anyAvailable = computed(() => props.attribute.terms.some((term) => props.isAvailable(term.id)));
const focusIndex = computed(() => Math.max(0, props.attribute.terms.findIndex((term) => term.id === props.selected)));

/** Smallest rendition of the first variant photo that contains the term (used as a crop when there is no hex). */
function photoFor(termId: number): string | null {
    const image = props.variants.find((v) => v.term_ids.includes(termId) && v.image)?.image;
    if (!image) return null;
    const candidates = (image.srcset ?? '')
        .split(',')
        .map((part) => part.trim().split(/\s+/))
        .filter(([url, width]) => url && width?.endsWith('w'))
        .sort((a, b) => parseInt(a[1]) - parseInt(b[1]));
    return candidates[0]?.[0] ?? image.src;
}

function choose(termId: number): void {
    if (props.isAvailable(termId) && termId !== props.selected) emit('select', termId);
}

async function onKey(event: KeyboardEvent, index: number): Promise<void> {
    const last = props.attribute.terms.length - 1;
    const forward = isRtl.value ? 'ArrowLeft' : 'ArrowRight';
    const backward = isRtl.value ? 'ArrowRight' : 'ArrowLeft';
    const target = {
        [forward]: index === last ? 0 : index + 1,
        [backward]: index === 0 ? last : index - 1,
        ArrowDown: index === last ? 0 : index + 1,
        ArrowUp: index === 0 ? last : index - 1,
        Home: 0,
        End: last,
    }[event.key];
    if (target === undefined) return;
    event.preventDefault();
    choose(props.attribute.terms[target].id);
    await nextTick();
    group.value?.querySelectorAll<HTMLButtonElement>('[role="radio"]')[target]?.focus();
}
</script>

<template>
    <div>
        <div class="mb-3 flex items-baseline justify-between gap-3">
            <p :id="legendId" class="text-sm text-ink">
                <template v-if="!anyAvailable">{{ t('storefront.product_unavailable') }}</template>
                <template v-else-if="shown">
                    {{ attribute.name }}:
                    <span class="font-bold text-copper-deep">{{ nameOf(shown) }}</span>
                    <span v-if="!isAvailable(shown)" class="text-muted"> — {{ t('storefront.out_of_stock') }}</span>
                </template>
                <span v-else class="text-muted">{{ t('storefront.choose_color') }}</span>
            </p>
            <span class="shrink-0 text-caption text-muted">{{ t('storefront.colors_count', { count: attribute.terms.length }) }}</span>
        </div>

        <div ref="group" role="radiogroup" :aria-labelledby="legendId" class="flex flex-wrap gap-2">
            <button
                v-for="(term, i) in attribute.terms"
                :key="term.id"
                type="button"
                role="radio"
                :aria-checked="term.id === selected"
                :aria-disabled="!isAvailable(term.id) || undefined"
                :aria-label="isAvailable(term.id) ? term.name : `${term.name}، ${t('storefront.out_of_stock')}`"
                :title="term.name"
                :tabindex="i === focusIndex ? 0 : -1"
                :class="[
                    'relative size-9 shrink-0 overflow-hidden rounded-full border border-line-strong bg-ground p-0 transition-transform duration-150 ease-selk',
                    term.id === selected ? 'scale-[1.08] shadow-[0_0_0_2px_var(--color-surface),0_0_0_4px_var(--color-copper)]' : 'pointer-fine:hover:scale-[1.08]',
                    !isAvailable(term.id) && 'opacity-45 after:absolute after:inset-x-[3px] after:top-1/2 after:h-[1.5px] after:-rotate-45 after:bg-ink',
                ]"
                :style="term.color ? { backgroundColor: term.color } : undefined"
                @click="choose(term.id)"
                @keydown="onKey($event, i)"
                @mouseenter="hovered = term.id"
                @mouseleave="hovered = null"
            >
                <img v-if="!term.color && photoFor(term.id)" :src="photoFor(term.id)!" alt="" class="size-full scale-[2.4] object-cover object-center" loading="lazy" />
                <span v-else-if="!term.color" class="flex size-full items-center justify-center text-xs text-muted" aria-hidden="true">{{ term.name.charAt(0) }}</span>
            </button>
        </div>
    </div>
</template>
