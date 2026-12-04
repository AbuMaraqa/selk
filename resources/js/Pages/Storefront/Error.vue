<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import SearchForm from '@/Components/Storefront/SearchForm.vue';
import SelkRose from '@/Components/Storefront/SelkRose.vue';
import SocialIcon from '@/Components/Storefront/SocialIcon.vue';
import { useRoseDraw } from '@/Composables/useRoseDraw';
import { useTrans } from '@/Composables/useTrans';
import type { SharedProps } from '@/types';

/**
 * Error page in the store layout (spec 3.12). 404: the wire rose draws itself, a search, the way back and the main
 * categories. Other statuses show their digits instead of the rose.
 */
const props = defineProps<{ status: number }>();
const { t } = useTrans();
const page = usePage<SharedProps>();

const notFound = computed(() => props.status === 404);
const categories = computed(() => (page.props.nav_categories ?? []).slice(0, 8));
const whatsapp = computed(() => page.props.site?.whatsapp ?? null);
const root = ref<HTMLElement | null>(null);
useRoseDraw(root, 0.9);
</script>

<template>
    <section ref="root" class="container-store flex flex-col items-center py-14 text-center md:py-20">
        <SelkRose v-if="notFound" class="h-30 w-auto text-copper" />
        <p v-else class="text-display text-ink tabular-nums" dir="ltr">{{ status }}</p>

        <h1 class="mt-6 text-page text-ink">{{ notFound ? t('storefront.not_found_title') : t(`http-statuses.${status}`) }}</h1>
        <p class="mt-3 max-w-[28rem] text-base text-muted">{{ notFound ? t('storefront.not_found_text') : t('storefront.error_text') }}</p>

        <div v-if="notFound" class="mt-8 w-full max-w-md">
            <SearchForm />
        </div>

        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <Link :href="route('storefront.home')" class="btn-primary h-12 px-6">{{ t('common.home') }}</Link>
            <Link :href="route('storefront.shop')" class="btn-secondary h-12 px-6">{{ t('storefront.shop') }}</Link>
            <a v-if="whatsapp" :href="`https://wa.me/${whatsapp}`" target="_blank" rel="noopener" class="btn-secondary h-12 px-6">
                <SocialIcon name="whatsapp" class="size-5 text-whatsapp-dark" />
                {{ t('storefront.whatsapp_us') }}
            </a>
        </div>

        <div v-if="notFound && categories.length" class="mt-14 w-full max-w-3xl">
            <p class="text-sm font-bold text-muted">{{ t('storefront.maybe_looking_for') }}</p>
            <div class="mt-4 flex flex-wrap justify-center gap-2">
                <Link v-for="c in categories" :key="c.id" :href="c.url" class="chip">{{ c.name }}</Link>
            </div>
        </div>
    </section>
</template>
