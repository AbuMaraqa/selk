<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useTrans } from '@/Composables/useTrans';

/** "مستعد لاقتناء قطعتك الفنية؟" (spec 3.3.8): quiet ground-soft band, centred, one CTA to the shop. */
const { t } = useTrans();
</script>

<template>
    <section class="bg-ground-soft">
        <div class="container-store py-14 text-center md:py-18">
            <div class="mx-auto max-w-[45rem]">
                <h2 class="text-band text-ink">{{ t('storefront.closing_title') }}</h2>
                <p class="mt-4 text-base leading-[1.9] text-muted">{{ t('storefront.closing_text') }}</p>
                <Link :href="route('storefront.shop')" class="btn-primary mt-8 h-13 px-8 text-base">{{ t('storefront.closing_cta') }}</Link>
            </div>
        </div>
    </section>
</template>
