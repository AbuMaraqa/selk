<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import SocialIcon from '@/Components/Storefront/SocialIcon.vue';
import { useAddedToCart } from '@/Composables/useAddedToCart';
import { stickyBarVisible } from '@/Composables/useCountdown';
import { useTrans } from '@/Composables/useTrans';
import type { SharedProps } from '@/types';

/**
 * Floating WhatsApp (his `.selk-wa--float`): physical right = inline-start in RTL. Ink icon on the green
 * (contrast). Rises above the product sticky bar; hidden on phones while the added-to-cart sheet is open.
 */
const page = usePage<SharedProps>();
const { t } = useTrans();
const added = useAddedToCart();
const url = computed(() =>
    page.props.site.whatsapp ? `https://wa.me/${page.props.site.whatsapp}?text=${encodeURIComponent(t('storefront.whatsapp_message_general'))}` : null,
);
</script>

<template>
    <a
        v-if="url"
        :href="url"
        target="_blank"
        rel="noopener"
        :aria-label="t('storefront.whatsapp_float')"
        :class="[
            'fixed start-5 z-30 inline-flex size-13 items-center justify-center rounded-full bg-whatsapp text-ink shadow-float transition-[transform,bottom,background-color] duration-200 ease-selk hover:-translate-y-0.5 hover:bg-whatsapp-dark md:size-14',
            stickyBarVisible ? 'bottom-24 lg:bottom-5' : 'bottom-5',
            added.state.open && 'max-md:hidden',
        ]"
    >
        <SocialIcon name="whatsapp" class="size-7" />
    </a>
</template>
