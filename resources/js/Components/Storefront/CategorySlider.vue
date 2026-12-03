<script setup lang="ts">
import { ref } from 'vue';
import CategoryTile from '@/Components/Storefront/CategoryTile.vue';
import RailArrows from '@/Components/Storefront/RailArrows.vue';
import ScrollRail from '@/Components/Storefront/ScrollRail.vue';
import SectionHeading from '@/Components/Storefront/SectionHeading.vue';
import type { CategoryCard } from '@/types';

/**
 * "تسوّق حسب التصنيف": a snap rail of category tiles (2.2 / 3 / 4 / 5 / 6 per view) with the arrows in the
 * heading. Used on the home page and above the shop grid (current category highlighted). Spec 3.3.5.
 */
withDefaults(defineProps<{ title: string; categories: CategoryCard[]; link?: string; linkLabel?: string; currentUrl?: string | null; as?: 'h2' | 'h3' }>(), {
    link: undefined,
    linkLabel: undefined,
    currentUrl: null,
    as: 'h2',
});
const rail = ref<InstanceType<typeof ScrollRail> | null>(null);
</script>

<template>
    <div>
        <SectionHeading :title="title" :link="link" :link-label="linkLabel" :as="as">
            <template #tools><RailArrows :rail="rail" /></template>
        </SectionHeading>
        <ScrollRail ref="rail" :label="title" class="mt-4 gap-3.5 md:mt-6 md:gap-5">
            <div
                v-for="category in categories"
                :key="category.id"
                class="w-[42%] shrink-0 snap-start pt-1 sm:w-[31%] md:w-[23.5%] lg:w-[18.6%] xl:w-[15.4%]"
            >
                <CategoryTile :category="category" :current="currentUrl === category.url" />
            </div>
        </ScrollRail>
    </div>
</template>
