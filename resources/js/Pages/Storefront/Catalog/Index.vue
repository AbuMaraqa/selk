<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';
import CategorySlider from '@/Components/Storefront/CategorySlider.vue';
import Icon from '@/Components/Storefront/Icon.vue';
import PageHeader from '@/Components/Storefront/PageHeader.vue';
import Pagination from '@/Components/Storefront/Pagination.vue';
import ProductGrid from '@/Components/Storefront/ProductGrid.vue';
import SelkRose from '@/Components/Storefront/SelkRose.vue';
import { useContentLang } from '@/Composables/useContentLang';
import { useTrans } from '@/Composables/useTrans';
import type { CategoryCard, Paginated, PaginationLink, ProductCard } from '@/types';
import { filtersToQuery, type CatalogFacets, type CatalogFilterState } from '@/types/catalog';

/**
 * Shop / category / search listing in his layout (spec 3.4): header, category slider, count + sort, a 2–5 column
 * grid and numbered pagination. No sidebar (no brands, and a price filter means nothing at one price).
 * The brand route still renders here (unlinked).
 */
const props = defineProps<{
    products: Paginated<ProductCard> & { meta: { total: number; from: number | null; to: number | null; links: PaginationLink[] } };
    category: { name: string; description: string | null; url: string } | null;
    brand: { name: string; description: string | null; url: string; logo: string | null } | null;
    facets: CatalogFacets;
    filters: CatalogFilterState;
    sorts: string[];
}>();

const { t } = useTrans();
const langOf = useContentLang();
/** The current category's text language, taken from its facet entry (the `category` prop carries none). */
const categoryLang = computed(() => langOf(props.facets.categories.find((c) => c.url === props.category?.url)?.content_locale));
const loading = ref(false);
const offStart = router.on('start', () => (loading.value = true));
const offFinish = router.on('finish', () => (loading.value = false));
onBeforeUnmount(() => {
    offStart();
    offFinish();
});

const baseUrl = computed(() => props.brand?.url ?? props.category?.url ?? route('storefront.shop'));
const title = computed(() => props.brand?.name ?? props.category?.name ?? (props.filters.q ? t('storefront.results_for', { q: props.filters.q }) : t('storefront.shop')));
const crumbs = computed(() => (props.category || props.brand || props.filters.q ? [{ name: t('storefront.shop'), url: route('storefront.shop') }, { name: title.value }] : [{ name: title.value }]));
const categories = computed<CategoryCard[]>(() => props.facets.categories.map((c) => ({ id: c.id, name: c.name, url: c.url, image: c.image, products_count: c.count, content_locale: c.content_locale })));
const empty = computed(() => props.products.data.length === 0);

function apply(changes: Partial<CatalogFilterState>): void {
    router.get(baseUrl.value, filtersToQuery({ ...props.filters, ...changes }), { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <div>
        <PageHeader :title="title" :description="category?.description ?? brand?.description ?? null" :crumbs="crumbs" :content-lang="categoryLang" />

        <div class="container-store">
            <div v-if="categories.length && !(filters.q && empty)" class="mt-7">
                <CategorySlider :title="t('storefront.shop_by_category')" :categories="categories" :current-url="category?.url ?? null" as="h2" />
            </div>

            <div v-if="!empty || filters.q || filters.sale" class="mt-10 mb-5 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <p v-if="!empty" class="text-sm text-muted" role="status">
                        {{ t('storefront.showing_results', { from: products.meta.from ?? 0, to: products.meta.to ?? 0, total: products.meta.total }) }}
                    </p>
                    <button v-if="filters.q" type="button" class="inline-flex h-9 items-center gap-1.5 rounded-full bg-ground px-3.5 text-sm text-ink hover:text-copper-deep" :aria-label="t('storefront.clear_search', { q: filters.q })" @click="apply({ q: null })">
                        «{{ filters.q }}» <Icon name="close" class="size-3.5" />
                    </button>
                    <button v-if="filters.sale" type="button" class="inline-flex h-9 items-center gap-1.5 rounded-full bg-ground px-3.5 text-sm text-ink hover:text-copper-deep" @click="apply({ sale: false })">
                        {{ t('storefront.on_sale_only') }} <Icon name="close" class="size-3.5" />
                    </button>
                </div>
                <div v-if="!empty" class="relative">
                    <label class="sr-only" for="sort">{{ t('storefront.sort_label') }}</label>
                    <select
                        id="sort"
                        class="h-11 appearance-none rounded-control border border-line bg-surface ps-3.5 pe-10 text-sm text-ink focus:border-copper focus:ring-3 focus:ring-copper/16 focus:outline-none"
                        :value="filters.sort"
                        @change="apply({ sort: ($event.target as HTMLSelectElement).value })"
                    >
                        <option v-for="sort in sorts" :key="sort" :value="sort">{{ t(`storefront.sort_${sort}`) }}</option>
                    </select>
                    <Icon name="chevron" class="pointer-events-none absolute end-3.5 top-1/2 size-4 -translate-y-1/2 rotate-90 text-muted" />
                </div>
            </div>

            <div v-if="!empty" :class="['transition-opacity duration-200', loading && 'opacity-60']" :aria-busy="loading">
                <ProductGrid :products="products.data" :priority-count="4" dense :hide-category="!!category" />
                <Pagination :links="products.meta.links" class="mt-12" />
            </div>

            <div v-else class="flex flex-col items-center py-20 text-center">
                <SelkRose class="h-16 w-auto text-copper opacity-55" />
                <template v-if="filters.q">
                    <p class="mt-4 text-base font-bold text-ink">{{ t('storefront.no_results_for', { q: filters.q }) }}</p>
                    <p class="mt-2 text-muted">{{ t('storefront.no_results_hint') }}</p>
                    <p v-if="categories.length" class="mt-8 text-sm font-bold text-muted">{{ t('storefront.maybe_looking_for') }}</p>
                    <div v-if="categories.length" class="mt-3 flex max-w-2xl flex-wrap justify-center gap-2">
                        <Link v-for="c in categories" :key="c.id" :href="c.url" :lang="langOf(c.content_locale)" class="chip">{{ c.name }}</Link>
                    </div>
                </template>
                <template v-else>
                    <p class="mt-4 text-base text-ink">{{ t('storefront.empty_category') }}</p>
                    <Link :href="route('storefront.shop')" class="btn-secondary mt-6">{{ t('storefront.browse_all') }}</Link>
                </template>
            </div>
        </div>
    </div>
</template>
