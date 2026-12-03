<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Icon from '@/Components/Storefront/Icon.vue';
import SocialIcon from '@/Components/Storefront/SocialIcon.vue';
import { useTrans } from '@/Composables/useTrans';
import type { SharedProps } from '@/types';

/**
 * Under the buy button (spec 3.6, amended Q6): the two real promises (cash on delivery, delivery regions) as plain
 * bordered rows, then "ask about this product on WhatsApp" with the product (and chosen colour) prefilled.
 */
const props = defineProps<{ productName: string; option?: string | null }>();
const page = usePage<SharedProps>();
const { t } = useTrans();

const whatsappUrl = computed(() => {
    const number = page.props.site.whatsapp;
    if (!number) return null;
    const url = typeof window !== 'undefined' ? window.location.href.split('#')[0] : '';
    const product = props.option ? `${props.productName} — ${props.option}` : props.productName;
    return `https://wa.me/${number}?text=${encodeURIComponent(t('storefront.whatsapp_product_message', { product, url }))}`;
});
const row = 'flex items-center gap-2.5 rounded-control border border-line px-4 py-3 text-sm text-ink';
</script>

<template>
    <div class="mt-5">
        <ul class="grid gap-2 sm:grid-cols-2">
            <li :class="row"><Icon name="shield" class="size-5 shrink-0 text-copper-deep" />{{ t('storefront.trust_cod') }}</li>
            <li :class="row"><Icon name="truck" class="size-5 shrink-0 text-copper-deep" />{{ t('storefront.trust_delivery') }}</li>
        </ul>
        <a v-if="whatsappUrl" :href="whatsappUrl" target="_blank" rel="noopener" class="btn-secondary mt-3 h-12 w-full">
            <SocialIcon name="whatsapp" class="size-5 text-whatsapp-dark" />
            {{ t('storefront.ask_whatsapp') }}
        </a>
    </div>
</template>
