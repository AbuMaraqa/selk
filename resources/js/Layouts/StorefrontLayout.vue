<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted } from 'vue';
import FlashToast from '@/Components/Common/FlashToast.vue';
import PageLoader from '@/Components/Common/PageLoader.vue';
import AddedToCartPanel from '@/Components/Storefront/AddedToCartPanel.vue';
import AnnouncementBar from '@/Components/Storefront/AnnouncementBar.vue';
import SiteFooter from '@/Components/Storefront/SiteFooter.vue';
import SiteHeader from '@/Components/Storefront/SiteHeader.vue';
import WhatsAppButton from '@/Components/Storefront/WhatsAppButton.vue';
import { syncScrollWithNavigation } from '@/Composables/useMotion';
import { useTrans } from '@/Composables/useTrans';

const { t } = useTrans();
const page = usePage();
/** Home and About end on their own full-width bands; every other page keeps air above the ink footer. */
const endsOnBand = computed(() => ['Storefront/Home/Index', 'Storefront/Pages/About'].includes(page.component));

// Native scrolling, as on the owner's site (no Lenis). The navigation sync stays: it only refreshes ScrollTrigger.
let off: (() => void) | undefined;
onMounted(() => (off = syncScrollWithNavigation()));
onBeforeUnmount(() => off?.());
</script>

<template>
    <a
        href="#main"
        class="sr-only focus:not-sr-only focus:fixed focus:start-4 focus:top-4 focus:z-[200] focus:rounded-control focus:bg-surface focus:px-4 focus:py-2 focus:shadow-lift"
    >
        {{ t('common.skip_to_content') }}
    </a>
    <PageLoader content="#main" />
    <div class="flex min-h-screen flex-col">
        <AnnouncementBar />
        <SiteHeader />
        <main id="main" :class="['flex-1', !endsOnBand && 'pb-16 lg:pb-24']">
            <slot />
        </main>
        <SiteFooter />
    </div>
    <WhatsAppButton />
    <AddedToCartPanel />
    <FlashToast />
</template>
