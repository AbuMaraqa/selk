<script setup lang="ts">
import { computed } from 'vue';
import { useCountdown } from '@/Composables/useCountdown';
import { useTrans } from '@/Composables/useTrans';

/** Price of the selected variant, sale badge, stock line, "you save" and the real sale countdown (spec 3.6). */
const props = defineProps<{
    variant: {
        price: string;
        regular_price: string | null;
        on_sale: boolean;
        trade_price?: boolean;
        discount_percent: number | null;
        saving: string | null;
        sale_ends_at: string | null;
        purchasable: boolean;
        stock_status: 'in_stock' | 'out_of_stock' | 'on_backorder';
    } | null;
    /** Shown when no variant is selected yet (e.g. "choose a colour"). */
    placeholder?: string;
}>();

const { t } = useTrans();
const { remaining } = useCountdown(computed(() => props.variant?.sale_ends_at));
const pad = (n: number) => String(n).padStart(2, '0');

const stock = computed(() => {
    if (!props.variant) return null;
    if (props.variant.stock_status === 'on_backorder') return { label: t('storefront.on_backorder'), ok: true };
    return props.variant.purchasable ? { label: t('storefront.in_stock'), ok: true } : { label: t('storefront.out_of_stock'), ok: false };
});
</script>

<template>
    <div class="mt-4" aria-live="polite">
        <template v-if="variant">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                <span :class="['text-2xl font-bold tabular-nums', variant.on_sale || variant.trade_price ? 'text-copper-deep' : 'text-ink']" dir="ltr">{{ variant.price }}</span>
                <del v-if="variant.regular_price" class="text-base text-muted tabular-nums" dir="ltr">{{ variant.regular_price }}</del>
                <span v-if="variant.trade_price" class="rounded-full bg-ink px-2.5 py-1.5 text-xs leading-none font-bold text-white">{{ t('storefront.trade_price') }}</span>
                <span v-else-if="variant.on_sale" class="rounded-full bg-copper-strong px-2.5 py-1.5 text-xs leading-none font-bold text-white">
                    <bdi v-if="variant.discount_percent" dir="ltr">{{ t('storefront.discount_badge', { percent: variant.discount_percent }) }}</bdi>
                    <template v-else>{{ t('storefront.sale') }}</template>
                </span>
            </div>

            <p v-if="stock" class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-caption">
                <span :class="['inline-flex items-center gap-1.5', stock.ok ? 'text-muted' : 'font-medium text-ink']">
                    <span v-if="stock.ok" class="size-2 rounded-full bg-success" aria-hidden="true" />
                    {{ stock.label }}
                </span>
                <span v-if="variant.saving" class="text-copper-deep">{{ t('storefront.you_save', { amount: variant.saving }) }}</span>
            </p>

            <p v-if="remaining" class="mt-3 inline-flex flex-wrap items-center gap-2 rounded-control bg-ground px-4 py-2.5 text-sm text-ink">
                <span>{{ t('storefront.offer_ends_in') }}</span>
                <span class="font-bold tabular-nums" dir="ltr">
                    <template v-if="remaining.days">{{ remaining.days }}{{ t('storefront.days_short') }} </template>{{ pad(remaining.hours) }}:{{ pad(remaining.minutes) }}:{{ pad(remaining.seconds) }}
                </span>
            </p>
        </template>
        <p v-else class="text-base text-muted">{{ placeholder ?? t('storefront.unavailable_combination') }}</p>
    </div>
</template>
