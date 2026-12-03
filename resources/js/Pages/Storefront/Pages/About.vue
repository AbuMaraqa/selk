<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import SelkRose from '@/Components/Storefront/SelkRose.vue';
import SocialIcon from '@/Components/Storefront/SocialIcon.vue';
import { useRoseDraw } from '@/Composables/useRoseDraw';
import { useTrans } from '@/Composables/useTrans';
import type { SharedProps } from '@/types';

/** "من نحن", his page (spec 3.11): hero with the drawn rose, the craft, the three steps, the ink invitation band. */
const { t } = useTrans();
const page = usePage<SharedProps>();
const whatsappUrl = computed(() =>
    page.props.site.whatsapp ? `https://wa.me/${page.props.site.whatsapp}?text=${encodeURIComponent(t('storefront.custom_order_message'))}` : null,
);
const rose = ref<HTMLElement | null>(null);
useRoseDraw(rose);
const steps = [1, 2, 3] as const;
</script>

<template>
    <div>
        <section class="bg-ground">
            <div class="container-store grid items-center gap-14 py-14 md:py-24 lg:grid-cols-[58fr_34fr]">
                <div>
                    <h1 class="rule-copper-page text-page text-ink">{{ t('storefront.about_title') }}</h1>
                    <p class="mt-5 max-w-[60ch] text-lg leading-[1.85] text-muted">{{ t('storefront.about_lead') }}</p>
                    <Link :href="route('storefront.shop')" class="btn-primary mt-8 h-13 px-8 text-base">{{ t('storefront.hero_cta') }}</Link>
                </div>
                <div ref="rose" class="flex justify-center">
                    <SelkRose :title="t('storefront.rose_alt')" class="h-40 w-auto text-copper md:h-52 lg:h-72" />
                </div>
            </div>
        </section>

        <section class="container-store py-14 md:py-24">
            <div class="max-w-[44rem]">
                <h2 class="text-band text-ink">{{ t('storefront.about_craft_title') }}</h2>
                <p class="mt-4 text-lg leading-[1.9] text-muted">{{ t('storefront.about_craft_p1') }}</p>
                <p class="mt-4 text-lg leading-[1.9] text-muted">{{ t('storefront.about_craft_p2') }}</p>
            </div>
        </section>

        <section class="container-store pb-14 md:pb-24">
            <h2 class="rule-copper text-section text-ink">{{ t('storefront.about_process_title') }}</h2>
            <ol class="mt-9 grid gap-9 lg:grid-cols-3">
                <li v-for="step in steps" :key="step" class="border-t border-line pt-6">
                    <p class="text-caption font-bold text-copper-deep">{{ t(`storefront.about_step${step}_number`) }}</p>
                    <h3 class="mt-2.5 text-xl font-bold text-ink">{{ t(`storefront.about_step${step}_title`) }}</h3>
                    <p class="mt-2.5 text-base leading-[1.85] text-muted">{{ t(`storefront.about_step${step}_text`) }}</p>
                </li>
            </ol>
        </section>

        <section class="bg-ink text-white">
            <div class="container-store py-14 md:py-20">
                <h2 class="text-band text-white">{{ t('storefront.about_cta_title') }}</h2>
                <p class="mt-4 max-w-[52ch] text-lg text-on-ink">{{ t('storefront.about_cta_text') }}</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <Link :href="route('storefront.shop')" class="btn-primary h-13 px-8 text-base shadow-none">{{ t('storefront.hero_cta') }}</Link>
                    <a v-if="whatsappUrl" :href="whatsappUrl" target="_blank" rel="noopener" class="btn-whatsapp h-13 px-7 text-base">
                        <SocialIcon name="whatsapp" class="size-5" />
                        {{ t('storefront.whatsapp_us') }}
                    </a>
                </div>
            </div>
        </section>
    </div>
</template>
