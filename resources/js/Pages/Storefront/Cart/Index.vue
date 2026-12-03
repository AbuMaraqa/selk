<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import ResponsiveImage from '@/Components/Common/ResponsiveImage.vue';
import Icon from '@/Components/Storefront/Icon.vue';
import OrderSummary from '@/Components/Storefront/OrderSummary.vue';
import PageHeader from '@/Components/Storefront/PageHeader.vue';
import QuantityInput from '@/Components/Storefront/QuantityInput.vue';
import SelkRose from '@/Components/Storefront/SelkRose.vue';
import { useTrans } from '@/Composables/useTrans';
import type { CartPayload } from '@/types/cart';

/** Cart (spec 3.7): one bordered list of rows (dividers, no nested cards) + the summary with checkout. */
const props = defineProps<{ cart: CartPayload | null }>();
const { t } = useTrans();
const busy = ref<number | null>(null);
const hasUnavailable = computed(() => !!props.cart?.items.some((i) => !i.available));
const canCheckout = computed(() => !!props.cart?.meets_minimum && !hasUnavailable.value);

function updateQuantity(itemId: number, quantity: number): void {
    router.patch(route('storefront.cart.update', itemId), { quantity }, {
        preserveScroll: true,
        only: ['cart', 'cart_count', 'flash', 'errors'],
        onStart: () => (busy.value = itemId),
        onFinish: () => (busy.value = null),
    });
}

function remove(itemId: number): void {
    router.delete(route('storefront.cart.destroy', itemId), {
        preserveScroll: true,
        only: ['cart', 'cart_count', 'flash'],
        onStart: () => (busy.value = itemId),
        onFinish: () => (busy.value = null),
    });
}
</script>

<template>
    <div>
        <PageHeader :title="t('cart.title')" />

        <div v-if="!cart || cart.items.length === 0" class="container-store flex flex-col items-center py-20 text-center">
            <SelkRose class="h-16 w-auto text-copper opacity-55" />
            <p class="mt-4 text-xl font-bold text-ink">{{ t('storefront.cart_empty') }}</p>
            <p class="mt-2 text-muted">{{ t('storefront.cart_empty_text') }}</p>
            <Link :href="route('storefront.shop')" class="btn-primary mt-8 h-12 px-8">{{ t('storefront.shop_now') }}</Link>
        </div>

        <div v-else class="container-store mt-7 grid items-start gap-8 lg:grid-cols-12">
            <ul class="divide-y divide-line rounded-card border border-line bg-surface px-4 sm:px-6 lg:col-span-8" role="list">
                <li v-for="item in cart.items" :key="item.id" :class="['flex gap-4 py-5 transition-opacity', busy === item.id && 'opacity-60']" :aria-busy="busy === item.id">
                    <Link :href="item.url" class="size-24 shrink-0 overflow-hidden rounded-media bg-ground" tabindex="-1" aria-hidden="true">
                        <ResponsiveImage :image="item.image" alt="" sizes="96px" img-class="size-full object-contain p-2" />
                    </Link>
                    <div class="flex min-w-0 flex-1 flex-col gap-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <Link :href="item.url" class="line-clamp-2 text-base font-bold text-ink hover:text-copper-deep">{{ item.name }}</Link>
                                <p v-if="item.variant_label" class="mt-1 text-caption text-muted">{{ item.variant_label }}</p>
                                <p v-if="!item.available" class="mt-1 text-caption font-medium text-danger">{{ t('storefront.item_unavailable_now') }}</p>
                            </div>
                            <p class="shrink-0 text-base font-bold text-ink tabular-nums" dir="ltr">{{ item.line_total }}</p>
                        </div>
                        <div class="mt-auto flex items-center justify-between gap-3">
                            <QuantityInput :model-value="item.quantity" :max="item.max_quantity ?? 999" size="sm" @commit="(q) => updateQuantity(item.id, q)" />
                            <button
                                type="button"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-control px-3 text-sm text-muted transition-colors hover:text-danger"
                                :aria-label="t('storefront.remove_item', { name: item.name })"
                                @click="remove(item.id)"
                            >
                                <Icon name="trash" class="size-4" />
                                {{ t('cart.remove') }}
                            </button>
                        </div>
                    </div>
                </li>
            </ul>

            <aside class="lg:sticky lg:top-28 lg:col-span-4">
                <OrderSummary :cart="cart">
                    <Link v-if="canCheckout" :href="route('storefront.checkout')" class="btn-primary mt-6 h-13 w-full text-base">{{ t('cart.checkout') }}</Link>
                    <button v-else type="button" class="btn-primary mt-6 h-13 w-full text-base" disabled>{{ t('cart.checkout') }}</button>
                    <p v-if="hasUnavailable" class="mt-3 text-center text-sm text-danger">{{ t('cart.item_unavailable') }}</p>
                    <p v-if="!cart.meets_minimum" class="mt-3 rounded-control bg-brand-50 px-4 py-3 text-sm text-copper-deep">
                        {{ cart.minimum_missing ? t('cart.minimum_missing', { amount: cart.minimum_missing }) : t('cart.below_minimum') }}
                    </p>
                    <p class="mt-4 flex items-center justify-center gap-2 text-sm text-muted">
                        <Icon name="shield" class="size-5 text-copper-deep" />
                        {{ t('storefront.trust_cod') }}
                    </p>
                    <p class="mt-4 text-center">
                        <Link :href="route('storefront.shop')" class="text-sm text-ink underline-offset-4 hover:underline">{{ t('cart.continue_shopping') }}</Link>
                    </p>
                </OrderSummary>
            </aside>
        </div>
    </div>
</template>
