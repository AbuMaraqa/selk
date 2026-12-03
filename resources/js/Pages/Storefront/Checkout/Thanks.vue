<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import SelkRose from '@/Components/Storefront/SelkRose.vue';
import { useTrans } from '@/Composables/useTrans';
import type { SharedProps } from '@/types';

/** Order placed (spec 3.8): rose, title, order number and total, what happens next, two ways on. */
defineProps<{ order: { number: string; total: string; phone: string } }>();
const { t } = useTrans();
const page = usePage<SharedProps>();
const signedIn = computed(() => !!page.props.auth.user);
</script>

<template>
    <div class="container-store flex flex-col items-center py-16 text-center lg:py-20">
        <SelkRose class="h-14 w-auto text-copper" />
        <h1 class="mt-6 text-page text-ink">{{ t('storefront.thanks_title') }}</h1>
        <dl class="mt-6 flex flex-wrap justify-center gap-x-8 gap-y-2 text-sm">
            <div class="flex gap-2">
                <dt class="text-muted">{{ t('cart.order_number') }}:</dt>
                <dd class="font-bold text-ink tabular-nums" dir="ltr">{{ order.number }}</dd>
            </div>
            <div class="flex gap-2">
                <dt class="text-muted">{{ t('cart.total') }}:</dt>
                <dd class="font-bold text-ink tabular-nums" dir="ltr">{{ order.total }}</dd>
            </div>
        </dl>
        <p class="mt-5 max-w-md text-muted">{{ t('cart.we_will_contact', { phone: `⁦${order.phone}⁩` }) }}</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <Link :href="route('storefront.shop')" class="btn-primary h-12 px-8">{{ t('cart.continue_shopping') }}</Link>
            <Link v-if="signedIn" :href="route('account.orders')" class="btn-secondary h-12 px-8">{{ t('account.my_orders') }}</Link>
        </div>
    </div>
</template>
