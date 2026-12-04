<script setup lang="ts">
import { Deferred, Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import Breadcrumbs from '@/Components/Storefront/Breadcrumbs.vue';
import ProductBuyBox from '@/Components/Storefront/ProductBuyBox.vue';
import ProductGallery from '@/Components/Storefront/ProductGallery.vue';
import ProductGrid from '@/Components/Storefront/ProductGrid.vue';
import ProductPriceBlock from '@/Components/Storefront/ProductPriceBlock.vue';
import ProductTrust from '@/Components/Storefront/ProductTrust.vue';
import SectionHeading from '@/Components/Storefront/SectionHeading.vue';
import StickyBuyBar from '@/Components/Storefront/StickyBuyBar.vue';
import VariantPicker from '@/Components/Storefront/VariantPicker.vue';
import { useAddedToCart } from '@/Composables/useAddedToCart';
import { useColorQuery } from '@/Composables/useColorQuery';
import { useContentLang } from '@/Composables/useContentLang';
import { useTrans } from '@/Composables/useTrans';
import { useVariantSelection } from '@/Composables/useVariantSelection';
import type { ProductCard } from '@/types';
import type { ProductDetail } from '@/types/product';

/** Product page (spec 3.6): gallery | info column (price, picker, buy row, promises, meta), then description,
 *  additional information and related products. Chenille colours are simple products: no picker, colour in the table. */
const props = defineProps<{ product: ProductDetail; breadcrumbs: { name: string; url: string }[]; related?: ProductCard[] }>();

const { t } = useTrans();
const added = useAddedToCart();
const langOf = useContentLang();
const productLang = computed(() => langOf(props.product.content_locale));
const { variationAttributes, selected, variant, isAvailable, select } = useVariantSelection(props.product.attributes, props.product.variants);
const pickers = computed(() => props.product.attributes.filter((a) => a.used_for_variations));
const infoAttributes = computed(() => props.product.attributes.filter((a) => !a.used_for_variations));
const colorAttribute = pickers.value.find((a) => a.display_type === 'color');
useColorQuery(colorAttribute, selected, select, isAvailable);

/** The chosen colour (name + hex) for the sticky bar, the WhatsApp text and the added panel. */
const chosenOption = computed(() => {
    const termId = colorAttribute ? selected[colorAttribute.id] : null;
    const term = colorAttribute?.terms.find((x) => x.id === termId);
    return term ? { name: term.name, color: term.color } : null;
});
const variantLabel = computed(() =>
    pickers.value
        .map((a) => a.terms.find((term) => term.id === selected[a.id])?.name)
        .filter(Boolean)
        .join('، ') || null,
);

const quantity = ref(1);
const adding = ref(false);
const buyRow = ref<HTMLElement | null>(null);
// A variant image (if any) leads the gallery when that variant is selected.
const galleryImages = computed(() => (variant.value?.image ? [variant.value.image, ...props.product.images] : props.product.images));
watch(variant, () => (quantity.value = 1));

const buyLabel = computed(() => {
    if (adding.value) return t('storefront.adding');
    if (!variant.value) return colorAttribute ? t('storefront.choose_color_first') : t('storefront.select_options');
    return variant.value.purchasable ? t('storefront.add_to_cart') : t('storefront.out_of_stock');
});

function addToCart(): void {
    const chosen = variant.value;
    if (!chosen?.purchasable || adding.value) return;
    const qty = quantity.value;
    router.post(
        route('storefront.cart.store'),
        { variant_id: chosen.id, quantity: qty },
        {
            preserveScroll: true,
            onStart: () => {
                adding.value = true;
                added.expect();
            },
            onSuccess: (page) => {
                if (page.props.flash?.error) return;
                added.show({ name: props.product.name, variant: variantLabel.value, image: chosen.image ?? props.product.images[0] ?? null, quantity: qty, price: chosen.price });
            },
            onFinish: () => (adding.value = false),
        },
    );
}
</script>

<template>
    <div class="container-store py-8 lg:py-12">
        <Breadcrumbs :items="breadcrumbs" />

        <div class="mt-6 grid items-start gap-8 md:grid-cols-2 lg:gap-12">
            <ProductGallery :images="galleryImages" :name="product.name" />

            <section class="md:sticky md:top-28" :aria-label="product.name">
                <Link v-if="product.category" :href="product.category.url" :lang="langOf(product.category.content_locale)" class="text-caption font-medium text-copper-deep hover:underline">{{ product.category.name }}</Link>
                <h1 :lang="productLang" class="mt-2 text-product text-ink">{{ product.name }}</h1>

                <ProductPriceBlock :variant="variant ?? null" :placeholder="colorAttribute ? t('storefront.choose_color') : undefined" />

                <!-- Sanitized on write (App\Support\RichText) -->
                <div v-if="product.short_description" :lang="productLang" class="rich-text mt-5" v-html="product.short_description" />

                <hr class="my-6 border-line" />

                <VariantPicker
                    v-if="variationAttributes.length"
                    :attributes="pickers"
                    :variants="product.variants"
                    :selected="selected"
                    :is-available="isAvailable"
                    class="mb-6"
                    @select="select"
                />

                <div ref="buyRow">
                    <ProductBuyBox v-model:quantity="quantity" :max="variant?.max_quantity ?? 999" :disabled="!variant?.purchasable" :adding="adding" :label="buyLabel" @add="addToCart" />
                </div>

                <ProductTrust :product-name="product.name" :option="variantLabel" />

                <dl class="mt-6 grid gap-2 border-t border-line pt-4 text-caption">
                    <div v-if="variant?.sku" class="flex gap-2">
                        <dt class="text-muted">{{ t('storefront.sku') }}:</dt>
                        <dd class="font-mono text-ink" dir="ltr">{{ variant.sku }}</dd>
                    </div>
                    <div v-if="product.category" class="flex gap-2">
                        <dt class="text-muted">{{ t('storefront.category_label') }}</dt>
                        <dd><Link :href="product.category.url" class="text-copper-deep hover:underline">{{ product.category.name }}</Link></dd>
                    </div>
                </dl>
            </section>
        </div>

        <section v-if="product.description" class="mt-16 max-w-[68ch]">
            <h2 class="rule-copper text-section text-ink">{{ t('storefront.description') }}</h2>
            <!-- Sanitized on write (App\Support\RichText) -->
            <div :lang="productLang" class="rich-text mt-5" v-html="product.description" />
        </section>

        <section v-if="infoAttributes.length" class="mt-16 max-w-[68ch]">
            <h2 class="rule-copper text-section text-ink">{{ t('storefront.additional_info') }}</h2>
            <table class="mt-5 w-full text-sm">
                <tbody>
                    <tr v-for="attribute in infoAttributes" :key="attribute.id" class="border-b border-line">
                        <th scope="row" class="w-1/3 py-3 pe-4 text-start font-medium text-muted">{{ attribute.name }}</th>
                        <td class="py-3 text-ink">{{ attribute.terms.map((term) => term.name).join('، ') }}</td>
                    </tr>
                </tbody>
            </table>
        </section>

        <!-- Hidden once loaded and empty; four cards at most (design ruling D-FE8). -->
        <section v-if="related === undefined || related.length" class="mt-20">
            <SectionHeading :title="t('storefront.related_products')" />
            <Deferred data="related">
                <template #fallback>
                    <div class="mt-6 grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-4 lg:grid-cols-4 lg:gap-5" aria-hidden="true">
                        <div v-for="n in 4" :key="n" class="rounded-card border border-line p-2.5">
                            <div class="aspect-[3/4] animate-pulse rounded-media bg-ground motion-reduce:animate-none" />
                            <div class="mt-3 h-3.5 w-2/5 animate-pulse rounded bg-ground motion-reduce:animate-none" />
                            <div class="mt-2 h-3.5 w-4/5 animate-pulse rounded bg-ground motion-reduce:animate-none" />
                        </div>
                    </div>
                </template>
                <ProductGrid :products="(related ?? []).slice(0, 4)" class="mt-6" />
            </Deferred>
        </section>

        <StickyBuyBar :target="buyRow" :price="variant?.price ?? null" :disabled="!variant?.purchasable" :adding="adding" :label="buyLabel" :option="chosenOption" @add="addToCart" />
    </div>
</template>
