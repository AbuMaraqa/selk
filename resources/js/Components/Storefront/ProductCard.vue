<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';
import ResponsiveImage from '@/Components/Common/ResponsiveImage.vue';
import Icon from '@/Components/Storefront/Icon.vue';
import { useAddedToCart } from '@/Composables/useAddedToCart';
import { useContentLang } from '@/Composables/useContentLang';
import { useTrans } from '@/Composables/useTrans';
import type { ProductCard } from '@/types';

/**
 * His `.selk-card` (spec 3.5): whole photo (3:4, contained, on ground), category label, two-line name, price,
 * full-width ink button. `dense` tightens the photo padding on listings; `hideCategory` drops the label on a
 * category page (every card would repeat the H1). Buttons line up across a row (card is h-full flex).
 * While adding, the button stays focusable (aria-disabled, repeat clicks ignored) so keyboard focus is not lost.
 */
const props = withDefaults(defineProps<{ product: ProductCard; priority?: boolean; dense?: boolean; hideCategory?: boolean }>(), {
    priority: false,
    dense: false,
    hideCategory: false,
});
const { t } = useTrans();
const added = useAddedToCart();
const langOf = useContentLang();
const adding = ref(false);
const justAdded = ref(false);
let addedTimer: number | undefined;

function quickAdd(): void {
    if (!props.product.default_variant_id || adding.value) return;
    router.post(
        route('storefront.cart.store'),
        { variant_id: props.product.default_variant_id, quantity: 1 },
        {
            preserveScroll: true,
            onStart: () => {
                adding.value = true;
                added.expect();
            },
            onSuccess: (page) => {
                if (page.props.flash?.error) return;
                justAdded.value = true;
                window.clearTimeout(addedTimer);
                addedTimer = window.setTimeout(() => (justAdded.value = false), 1600);
                added.show({ name: props.product.name, variant: null, image: props.product.image, quantity: 1, price: props.product.price });
            },
            onFinish: () => (adding.value = false),
        },
    );
}
onBeforeUnmount(() => window.clearTimeout(addedTimer));

const soldOut = computed(() => !props.product.in_stock);
</script>

<template>
    <article
        :class="[
            'group flex h-full w-full flex-col rounded-[14px] border border-line bg-surface p-2 transition duration-250 ease-selk hover:-translate-y-1 hover:border-copper/35 hover:shadow-lift md:rounded-card',
            !dense && 'md:p-2.5',
        ]"
    >
        <Link :href="product.url" class="relative block aspect-[3/4] overflow-hidden rounded-media bg-ground" tabindex="-1" aria-hidden="true">
            <ResponsiveImage
                :image="product.image"
                :priority="priority"
                :alt="product.name"
                sizes="(min-width: 1280px) 230px, (min-width: 1024px) 23vw, (min-width: 768px) 31vw, 46vw"
                :img-class="[
                    'size-full object-contain transition-transform duration-400 ease-selk group-hover:scale-[1.04]',
                    dense ? 'p-2' : 'p-3',
                    soldOut && 'opacity-55 saturate-60',
                ].filter(Boolean).join(' ')"
            />
            <span v-if="product.trade_price" class="absolute start-3 top-3 rounded-full bg-ink px-2.5 py-1.5 text-xs leading-none font-bold text-white">
                {{ t('storefront.trade_price') }}
            </span>
            <span v-else-if="soldOut" class="absolute start-3 top-3 rounded-full bg-ink px-2.5 py-1.5 text-xs leading-none font-bold text-white">
                {{ t('storefront.out_of_stock') }}
            </span>
            <span v-else-if="product.on_sale" class="absolute start-3 top-3 rounded-full bg-copper-strong px-2.5 py-1.5 text-xs leading-none font-bold text-white">
                <bdi v-if="product.discount_percent" dir="ltr">{{ t('storefront.discount_badge', { percent: product.discount_percent }) }}</bdi>
                <template v-else>{{ t('storefront.sale') }}</template>
            </span>
        </Link>

        <div class="flex flex-1 flex-col gap-1.5 px-1.5 pt-3 pb-1.5">
            <p v-if="!hideCategory && product.category" class="truncate text-caption font-medium text-copper-deep">{{ product.category }}</p>
            <h3 :class="['line-clamp-2 min-h-[3em] text-sm leading-[1.5] font-bold md:text-base', soldOut ? 'text-muted' : 'text-ink']">
                <Link :href="product.url" :lang="langOf(product.content_locale)" class="transition-colors hover:text-copper-deep">{{ product.name }}</Link>
            </h3>
            <p class="mt-auto flex flex-wrap items-baseline gap-x-1.5 tabular-nums">
                <del v-if="product.regular_price" class="text-caption text-muted" dir="ltr">{{ product.regular_price }}</del>
                <span :class="['text-base font-bold', soldOut ? 'text-muted line-through' : product.on_sale || product.trade_price ? 'text-copper-deep' : 'text-ink']">
                    <template v-if="product.price_max">{{ t('storefront.from_price', { price: product.price }) }}</template>
                    <bdi v-else dir="ltr">{{ product.price }}</bdi>
                </span>
            </p>

            <p v-if="soldOut" class="flex h-11 items-center justify-center text-caption text-muted">{{ t('storefront.out_of_stock') }}</p>
            <button
                v-else-if="product.default_variant_id"
                type="button"
                :class="['btn h-11 w-full px-3 text-sm font-medium text-white aria-disabled:cursor-progress', justAdded ? 'bg-copper-deep' : 'bg-ink hover:bg-copper-deep']"
                :aria-disabled="adding || undefined"
                :aria-busy="adding"
                :aria-label="`${t('storefront.add_to_cart')}: ${product.name}`"
                @click="quickAdd"
            >
                <span v-if="adding" class="size-4 animate-spin rounded-full border-2 border-current border-e-transparent" aria-hidden="true" />
                <Icon v-else-if="justAdded" name="check" class="size-4.5" />
                {{ adding ? t('storefront.adding') : justAdded ? t('storefront.added_to_cart') : t('storefront.add_to_cart') }}
            </button>
            <Link v-else :href="product.url" class="btn-dark h-11 w-full px-3 text-sm font-medium">{{ t('storefront.select_options') }}</Link>
        </div>
    </article>
</template>
