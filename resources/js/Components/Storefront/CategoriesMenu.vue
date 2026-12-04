<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, ref, useId } from 'vue';
import Icon from '@/Components/Storefront/Icon.vue';
import { onClickOutside } from '@/Composables/onClickOutside';
import { useTrans } from '@/Composables/useTrans';
import type { NavCategory } from '@/types';

/**
 * "التصنيفات ▾" in the desktop nav (spec 3.1). Opens on click / Enter / Space; with a fine pointer also on hover
 * after a 120 ms intent delay. Esc, an outside click or a navigation closes it; Esc returns focus to the button.
 */
defineProps<{ categories: NavCategory[]; active: boolean; linkClass: string }>();
const { t } = useTrans();
const panelId = useId();
const open = ref(false);
const root = ref<HTMLElement | null>(null);
const button = ref<HTMLButtonElement | null>(null);
let intent: ReturnType<typeof setTimeout> | undefined;

const finePointer = () => typeof window !== 'undefined' && window.matchMedia('(pointer: fine)').matches;
function hover(next: boolean): void {
    if (!finePointer()) return;
    clearTimeout(intent);
    intent = setTimeout(() => (open.value = next), 120);
}
function close(refocus = false): void {
    open.value = false;
    if (refocus) button.value?.focus();
}

onClickOutside(root, () => close());
/** Tabbing out of the button + panel closes the menu (keyboard users never get a stranded open panel). */
function onFocusOut(event: FocusEvent): void {
    const next = event.relatedTarget as Node | null;
    if (next && !root.value?.contains(next)) close();
}
const off = router.on('start', () => close());
onBeforeUnmount(() => {
    off();
    clearTimeout(intent);
});
const page = usePage();
const path = (url: string) => decodeURIComponent(new URL(url, 'http://x').pathname);
const isCurrent = (url: string) => path(url) === path(page.url);
</script>

<template>
    <div ref="root" class="relative" @mouseenter="hover(true)" @mouseleave="hover(false)" @keydown.esc="close(true)" @focusout="onFocusOut">
        <button
            ref="button"
            type="button"
            :class="[linkClass, 'inline-flex items-center gap-1', (active || open) && 'text-copper-deep after:scale-x-100']"
            :aria-expanded="open"
            :aria-controls="panelId"
            @click="open = !open"
        >
            {{ t('storefront.categories_nav') }}
            <Icon name="chevron" :class="['size-3.5 rotate-90 transition-transform duration-200', open && '-rotate-90']" />
        </button>
        <Transition
            enter-active-class="transition duration-200 ease-selk"
            enter-from-class="opacity-0 -translate-y-1"
            leave-active-class="transition duration-150"
            leave-to-class="opacity-0"
        >
            <div v-show="open" :id="panelId" class="absolute start-0 top-full z-50 pt-2">
                <ul class="w-60 rounded-media border border-line bg-surface p-2 shadow-lift">
                    <li>
                        <Link
                            :href="route('storefront.shop')"
                            class="flex h-10 items-center rounded-control px-3.5 text-sm font-bold text-ink hover:bg-ground hover:text-copper-deep"
                        >
                            {{ t('storefront.all_products') }}
                        </Link>
                    </li>
                    <li v-for="category in categories" :key="category.id">
                        <Link
                            :href="category.url"
                            :aria-current="isCurrent(category.url) ? 'page' : undefined"
                            :class="[
                                'flex h-10 items-center rounded-control px-3.5 text-sm hover:bg-ground hover:text-copper-deep',
                                isCurrent(category.url) ? 'bg-ground text-copper-deep' : 'text-ink',
                            ]"
                        >
                            {{ category.name }}
                        </Link>
                    </li>
                </ul>
            </div>
        </Transition>
    </div>
</template>
