<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import ResponsiveImage from '@/Components/Common/ResponsiveImage.vue';
import SelkRose from '@/Components/Storefront/SelkRose.vue';
import { useContentLang } from '@/Composables/useContentLang';
import { useTrans } from '@/Composables/useTrans';
import type { CategoryCard } from '@/types';

/** One category: square photo well (rose mark when there is no photo) and the name. Spec 3.3.5. */
withDefaults(defineProps<{ category: CategoryCard; current?: boolean; showCount?: boolean; sizes?: string }>(), {
    current: false,
    showCount: false,
    sizes: '(min-width: 1280px) 190px, (min-width: 1024px) 185px, (min-width: 768px) 23vw, (min-width: 640px) 31vw, 42vw',
});
const { t } = useTrans();
const langOf = useContentLang();
</script>

<template>
    <Link :href="category.url" class="group block" :aria-current="current ? 'page' : undefined">
        <span
            :class="[
                'relative flex aspect-square items-center justify-center overflow-hidden rounded-card border bg-ground transition duration-250 ease-selk',
                'group-hover:-translate-y-1 group-hover:border-copper/40 group-hover:bg-ground-soft group-hover:shadow-lift',
                current ? 'border-copper' : 'border-line',
            ]"
        >
            <ResponsiveImage
                v-if="category.image"
                :image="category.image"
                alt=""
                :sizes="sizes"
                img-class="size-full object-cover transition-transform duration-400 ease-selk group-hover:scale-105"
            />
            <SelkRose
                v-else
                class="h-auto w-[42%] text-copper opacity-55 transition duration-400 ease-selk group-hover:-rotate-12 group-hover:scale-106 group-hover:opacity-95"
            />
        </span>
        <span
            :lang="langOf(category.content_locale)"
            :class="['mt-3 line-clamp-2 block text-center text-base font-bold transition-colors group-hover:text-copper-deep', current ? 'text-copper-deep' : 'text-ink']"
        >
            {{ category.name }}
        </span>
        <span v-if="showCount && category.products_count" class="mt-0.5 block text-center text-caption text-muted">
            {{ t('storefront.products_count', { count: category.products_count }) }}
        </span>
    </Link>
</template>
