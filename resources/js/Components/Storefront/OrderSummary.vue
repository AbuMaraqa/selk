<script setup lang="ts">
import Icon from '@/Components/Storefront/Icon.vue';
import { useTrans } from '@/Composables/useTrans';
import type { CartPayload } from '@/types/cart';

/** Totals card shared by cart and checkout (spec 3.7). Actions go in the default slot. */
defineProps<{ cart: CartPayload }>();
const { t } = useTrans();
</script>

<template>
    <div class="rounded-card border border-line bg-surface p-6">
        <h2 class="text-lg font-bold text-ink">{{ t('cart.order_summary') }}</h2>

        <!-- Free-shipping nudge (only when the owner set a threshold). -->
        <div v-if="cart.free_shipping" class="mt-4 rounded-control bg-brand-50 p-4">
            <p class="flex items-center gap-2 text-sm font-medium text-copper-deep">
                <Icon name="truck" class="size-5 shrink-0" />
                <span v-if="cart.free_shipping.remaining">{{ t('cart.free_shipping_remaining', { amount: cart.free_shipping.remaining }) }}</span>
                <span v-else>{{ t('cart.free_shipping_unlocked') }}</span>
            </p>
            <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-surface" role="progressbar" :aria-valuenow="cart.free_shipping.progress" aria-valuemin="0" aria-valuemax="100">
                <div class="h-full rounded-full bg-copper transition-[width] duration-500" :style="{ width: `${cart.free_shipping.progress}%` }" />
            </div>
        </div>

        <dl class="mt-5 space-y-3 text-sm">
            <div class="flex justify-between gap-4">
                <dt class="text-muted">{{ t('cart.subtotal') }}</dt>
                <dd class="font-medium text-ink tabular-nums" dir="ltr">{{ cart.subtotal }}</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-muted">{{ t('cart.shipping') }}</dt>
                <dd v-if="cart.shipping_selected" :class="['font-medium tabular-nums', cart.shipping_total ? 'text-ink' : 'text-success']" dir="ltr">{{ cart.shipping_total ?? t('cart.free') }}</dd>
                <dd v-else class="text-muted">{{ t('cart.shipping_at_checkout') }}</dd>
            </div>
            <div class="flex items-baseline justify-between gap-4 border-t border-line pt-4">
                <dt class="font-bold text-ink">{{ cart.shipping_selected ? t('cart.total') : t('cart.total_before_shipping') }}</dt>
                <dd class="text-lg font-bold text-ink tabular-nums" dir="ltr">{{ cart.total }}</dd>
            </div>
        </dl>
        <slot />
    </div>
</template>
