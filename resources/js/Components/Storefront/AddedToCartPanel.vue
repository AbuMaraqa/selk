<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted } from 'vue';
import ResponsiveImage from '@/Components/Common/ResponsiveImage.vue';
import Icon from '@/Components/Storefront/Icon.vue';
import { useAddedToCart } from '@/Composables/useAddedToCart';
import { useTrans } from '@/Composables/useTrans';

/**
 * "Added to cart" confirmation (spec 3.9): top-end popover on desktop, bottom sheet on phones. A polite live
 * region that never takes focus; auto-dismisses (paused while hovered/focused), Esc or any page visit closes it.
 */
const { t } = useTrans();
const { state, close, pause, resume } = useAddedToCart();

const onKey = (event: KeyboardEvent) => event.key === 'Escape' && state.open && close();
const off = router.on('start', (event) => {
    if (event.detail.visit.method === 'get') close();
});
onMounted(() => document.addEventListener('keydown', onKey));
onBeforeUnmount(() => {
    off();
    document.removeEventListener('keydown', onKey);
});
</script>

<template>
    <div role="status" aria-live="polite">
        <Transition
            enter-active-class="transition duration-200 ease-selk"
            enter-from-class="opacity-0 max-md:translate-y-4 md:-translate-y-1.5"
            leave-active-class="transition duration-150"
            leave-to-class="opacity-0"
        >
            <section
                v-if="state.open && state.item"
                class="fixed inset-x-0 bottom-0 z-50 rounded-t-card border border-line bg-surface p-5 shadow-lift md:inset-x-auto md:end-6 md:bottom-auto md:top-30 md:w-90 lg:top-34 md:rounded-card"
                :aria-label="t('storefront.added_to_cart')"
                @mouseenter="pause"
                @mouseleave="resume"
                @focusin="pause"
                @focusout="resume"
            >
                <div class="flex items-center justify-between gap-3">
                    <p class="flex items-center gap-2 text-sm font-bold text-ink">
                        <Icon name="check" class="size-5 text-copper-deep" />
                        {{ t('storefront.added_to_cart') }}
                    </p>
                    <button type="button" class="-me-2 inline-flex size-11 items-center justify-center rounded-full text-muted hover:bg-ground hover:text-ink" :aria-label="t('common.close')" @click="close">
                        <Icon name="close" class="size-5" />
                    </button>
                </div>

                <div class="mt-3 flex gap-3">
                    <span class="size-16 shrink-0 overflow-hidden rounded-media bg-ground">
                        <ResponsiveImage :image="state.item.image" alt="" sizes="64px" img-class="size-full object-contain p-1" />
                    </span>
                    <div class="min-w-0">
                        <p class="line-clamp-2 text-sm font-bold text-ink">{{ state.item.name }}</p>
                        <p v-if="state.item.variant" class="text-caption text-muted">{{ state.item.variant }}</p>
                        <p class="mt-1 text-caption text-muted">
                            <bdi dir="ltr" class="tabular-nums">{{ state.item.quantity }} × {{ state.item.price }}</bdi>
                        </p>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-2">
                    <Link :href="route('storefront.cart')" class="btn-secondary h-11 px-3">{{ t('storefront.view_cart') }}</Link>
                    <Link :href="route('storefront.checkout')" class="btn-primary h-11 px-3 shadow-none">{{ t('cart.checkout') }}</Link>
                </div>
            </section>
        </Transition>
    </div>
</template>
