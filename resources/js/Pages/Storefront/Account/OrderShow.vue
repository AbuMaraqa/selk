<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AccountShell from '@/Components/Storefront/AccountShell.vue';
import Icon from '@/Components/Storefront/Icon.vue';
import OrderStatusPill from '@/Components/Storefront/OrderStatusPill.vue';
import { useTrans } from '@/Composables/useTrans';

defineProps<{
    order: {
        number: string; status: string; total: string; date: string; subtotal: string; shipping_total: string;
        shipping_city: string | null; shipping_address: string | null; shipping_method: string | null; customer_note: string | null; invoice_url: string | null;
        items: { id: number; name: string; variant_label: string | null; quantity: number; unit_price: string; line_total: string }[];
    };
}>();
const { t } = useTrans();
</script>

<template>
    <AccountShell :title="t('account.order', { number: order.number })">
        <div class="mb-5 flex flex-wrap items-center gap-3 text-sm text-muted">
            <OrderStatusPill :status="order.status" /> <span>{{ order.date }}</span>
            <a v-if="order.invoice_url" :href="order.invoice_url" class="btn-secondary ms-auto h-10 gap-2 px-4 text-sm font-bold" download>
                <Icon name="arrow" class="size-4 rotate-90" />{{ t('invoices.download') }}
            </a>
            <Link :href="route('account.orders')" :class="['font-bold text-copper-deep hover:underline', !order.invoice_url && 'ms-auto']">{{ t('common.back') }}</Link>
        </div>
        <div class="grid gap-6 lg:grid-cols-3">
            <ul class="divide-y divide-line rounded-card bg-surface px-5 border border-line lg:col-span-2">
                <li v-for="item in order.items" :key="item.id" class="flex items-center justify-between gap-4 py-4 text-sm">
                    <div>
                        <p class="font-bold text-ink">{{ item.name }}</p>
                        <p class="text-xs text-muted">{{ item.variant_label }} · {{ item.quantity }} × <span dir="ltr">{{ item.unit_price }}</span></p>
                    </div>
                    <b dir="ltr">{{ item.line_total }}</b>
                </li>
            </ul>
            <aside class="space-y-4">
                <dl class="space-y-2 rounded-card bg-surface p-5 text-sm border border-line">
                    <div class="flex justify-between"><dt class="text-muted">{{ t('cart.subtotal') }}</dt><dd dir="ltr">{{ order.subtotal }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">{{ t('cart.shipping') }}</dt><dd dir="ltr">{{ order.shipping_total }}</dd></div>
                    <div class="flex justify-between border-t border-line pt-2 text-base font-bold text-ink"><dt>{{ t('cart.total') }}</dt><dd dir="ltr">{{ order.total }}</dd></div>
                </dl>
                <div class="rounded-card bg-surface p-5 text-sm border border-line">
                    <p class="font-bold text-ink">{{ t('cart.delivery_details') }}</p>
                    <p v-if="order.shipping_method" class="mt-2 font-bold text-ink">{{ order.shipping_method }}</p>
                    <p v-if="order.shipping_city || order.shipping_address" class="mt-1 text-muted">{{ [order.shipping_city, order.shipping_address].filter(Boolean).join(' — ') }}</p>
                    <p v-if="order.customer_note" class="mt-2 whitespace-pre-line text-muted">{{ order.customer_note }}</p>
                </div>
            </aside>
        </div>
    </AccountShell>
</template>
