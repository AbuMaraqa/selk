<script setup lang="ts">
import CategoryTile from '@/Components/Storefront/CategoryTile.vue';
import PageHeader from '@/Components/Storefront/PageHeader.vue';
import { useTrans } from '@/Composables/useTrans';
import type { CategoryCard } from '@/types';

/** All categories as his tiles, with the product count under each name (spec 3.4, "Categories index"). */
defineProps<{ categories: (CategoryCard & { products_count: number })[] }>();
const { t } = useTrans();
</script>

<template>
    <div>
        <PageHeader :title="t('storefront.categories_title')" />
        <div class="container-store mt-7">
            <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5 lg:gap-5">
                <li v-for="category in categories" :key="category.id">
                    <CategoryTile :category="category" show-count sizes="(min-width: 1024px) 230px, (min-width: 640px) 31vw, 46vw" />
                </li>
            </ul>
        </div>
    </div>
</template>
