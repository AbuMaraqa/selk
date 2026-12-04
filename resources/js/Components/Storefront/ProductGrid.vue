<script setup lang="ts">
import ProductCard from '@/Components/Storefront/ProductCard.vue';
import type { ProductCard as ProductCardType } from '@/types';

/**
 * Product grid: 2 / 3 / 4 columns, never more (his `columns-4`; 24 per page fills whole rows). `dense` (listing pages
 * only, spec 3.4.1) tightens the card and photo padding so 41 near-identical colour cards scan by their photos.
 */
withDefaults(defineProps<{ products: ProductCardType[]; priorityCount?: number; dense?: boolean; hideCategory?: boolean }>(), {
    priorityCount: 0,
    dense: false,
    hideCategory: false,
});
</script>

<template>
    <div class="grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-4 lg:grid-cols-4 lg:gap-5">
        <ProductCard
            v-for="(product, i) in products"
            :key="product.id"
            :product="product"
            :priority="i < priorityCount"
            :dense="dense"
            :hide-category="hideCategory"
        />
    </div>
</template>
