<script setup lang="ts">
import { computed } from 'vue';
import CategorySlider from '@/Components/Storefront/CategorySlider.vue';
import ClosingCta from '@/Components/Storefront/Home/ClosingCta.vue';
import CustomOrderBand from '@/Components/Storefront/Home/CustomOrderBand.vue';
import FeatureTrio from '@/Components/Storefront/Home/FeatureTrio.vue';
import HeroSection from '@/Components/Storefront/Home/HeroSection.vue';
import ProductSection from '@/Components/Storefront/Home/ProductSection.vue';
import { useTrans } from '@/Composables/useTrans';
import type { CategoryCard, ProductCard } from '@/types';

/**
 * Selk home, in the owner's section order (design spec 3.3): hero → features → categories → new arrivals →
 * offers → featured → custom-order band → closing CTA. Product sections with no products are omitted, and the
 * ground / white bands keep alternating over the sections that are actually shown.
 */
const props = defineProps<{
    hero: { title: string; subtitle: string; image: { src: string; srcset: string } | null };
    categories: CategoryCard[];
    newArrivals: ProductCard[];
    featured: ProductCard[];
    offers: ProductCard[];
}>();

const { t } = useTrans();

const sections = computed(() =>
    [
        { key: 'new', title: t('storefront.new_arrivals'), products: props.newArrivals, link: route('storefront.shop', { sort: 'newest' }) },
        { key: 'offers', title: t('storefront.on_sale_title'), products: props.offers, link: route('storefront.shop', { sale: 1 }) },
        { key: 'featured', title: t('storefront.featured'), subtitle: t('storefront.featured_subtitle'), products: props.featured, link: route('storefront.shop') },
    ]
        .filter((section) => section.products.length > 0)
        .map((section, i) => ({ ...section, tone: i % 2 === 0 ? ('ground' as const) : ('surface' as const) })),
);
</script>

<template>
    <div>
        <HeroSection v-bind="hero" />
        <FeatureTrio />

        <section v-if="categories.length" class="container-store py-12 md:py-16 lg:py-18">
            <CategorySlider
                :title="t('storefront.shop_by_category')"
                :categories="categories"
                :link="route('storefront.categories')"
                :link-label="t('storefront.view_all')"
            />
        </section>

        <ProductSection
            v-for="section in sections"
            :key="section.key"
            :title="section.title"
            :subtitle="section.subtitle"
            :products="section.products"
            :link="section.link"
            :link-label="t('storefront.view_all')"
            :tone="section.tone"
        />

        <CustomOrderBand />
        <ClosingCta />
    </div>
</template>
