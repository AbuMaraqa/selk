<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import SelkRose from '@/Components/Storefront/SelkRose.vue';
import SocialIcon from '@/Components/Storefront/SocialIcon.vue';
import { useTrans } from '@/Composables/useTrans';
import type { SharedProps } from '@/types';

/** "هل تبحث عن تصميم خاص بك؟" (spec 3.3.7): solid ink band, his copy, WhatsApp with a prefilled message. */
const { t } = useTrans();
const page = usePage<SharedProps>();
const url = computed(() =>
    page.props.site.whatsapp ? `https://wa.me/${page.props.site.whatsapp}?text=${encodeURIComponent(t('storefront.custom_order_message'))}` : null,
);
</script>

<template>
    <section class="bg-ink text-white">
        <div class="container-store grid items-center gap-12 py-16 md:py-24 lg:grid-cols-[1fr_auto]">
            <div>
                <h2 class="text-band text-white">{{ t('storefront.custom_order_title') }}</h2>
                <p class="mt-4 max-w-[60ch] text-base leading-[1.9] text-on-ink">{{ t('storefront.custom_order_text') }}</p>
                <a v-if="url" :href="url" target="_blank" rel="noopener" class="btn-whatsapp mt-8 h-13 px-7 text-base">
                    <SocialIcon name="whatsapp" class="size-5" />
                    {{ t('storefront.custom_order_cta') }}
                </a>
            </div>
            <SelkRose class="hidden h-40 w-auto text-copper-soft lg:block" />
        </div>
    </section>
</template>
