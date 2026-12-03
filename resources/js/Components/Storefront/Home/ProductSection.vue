<script setup lang="ts">
import { ref } from 'vue';
import ProductCard from '@/Components/Storefront/ProductCard.vue';
import RailArrows from '@/Components/Storefront/RailArrows.vue';
import ScrollRail from '@/Components/Storefront/ScrollRail.vue';
import SectionHeading from '@/Components/Storefront/SectionHeading.vue';
import type { ProductCard as ProductCardType } from '@/types';

/** A home product band (new arrivals / offers / featured): heading + snap rail, 2 / 3 / 4 cards. Spec 3.3.6. */
withDefaults(defineProps<{ title: string; subtitle?: string; products: ProductCardType[]; link?: string; linkLabel?: string; tone?: 'surface' | 'ground' }>(), {
    subtitle: undefined,
    link: undefined,
    linkLabel: undefined,
    tone: 'surface',
});
const rail = ref<InstanceType<typeof ScrollRail> | null>(null);
</script>

<template>
    <section v-if="products.length" :class="tone === 'ground' ? 'bg-ground' : 'bg-surface'">
        <div class="container-store py-12 md:py-16 lg:py-18">
            <SectionHeading :title="title" :subtitle="subtitle" :link="link" :link-label="linkLabel">
                <template #tools><RailArrows :rail="rail" /></template>
            </SectionHeading>
            <ScrollRail ref="rail" :label="title" class="mt-4 gap-3 pt-1 md:mt-6 md:gap-5">
                <div v-for="product in products" :key="product.id" class="flex w-[46%] shrink-0 snap-start sm:w-[31%] lg:w-[23.5%]">
                    <ProductCard :product="product" />
                </div>
            </ScrollRail>
        </div>
    </section>
</template>
