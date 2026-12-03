<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import AccountMenu from '@/Components/Storefront/AccountMenu.vue';
import CategoriesMenu from '@/Components/Storefront/CategoriesMenu.vue';
import Icon from '@/Components/Storefront/Icon.vue';
import MobileMenu from '@/Components/Storefront/MobileMenu.vue';
import SearchOverlay from '@/Components/Storefront/SearchOverlay.vue';
import { useGsap } from '@/Composables/useMotion';
import { useTrans } from '@/Composables/useTrans';
import type { SharedProps } from '@/types';

/** Sticky white header (his `.site-header`): logo, five-item nav, search / account / cart. Spec 3.1. */
const page = usePage<SharedProps>();
const { t } = useTrans();

const site = computed(() => page.props.site);
const user = computed(() => page.props.auth.user);
const categories = computed(() => page.props.nav_categories ?? []);
const cartCount = computed(() => page.props.cart_count);
const logoAlt = computed(() => [site.value.name, site.value.tagline].filter(Boolean).join(' — '));

const searchOpen = ref(false);
const mobileOpen = ref(false);
const is = (...names: string[]) => names.some((name) => route().current(name));

const nav = computed(() => [
    { label: t('common.home'), href: route('storefront.home'), active: is('storefront.home') },
    { label: t('storefront.shop'), href: route('storefront.shop'), active: is('storefront.shop', 'storefront.product') },
    { label: t('storefront.about_us'), href: route('storefront.about'), active: is('storefront.about') },
    { label: t('storefront.contact_us'), href: route('storefront.contact'), active: is('storefront.contact') },
]);

const linkClass =
    'relative px-4 py-2 text-base font-medium text-ink transition-colors duration-200 hover:text-copper-deep ' +
    'after:absolute after:inset-x-4 after:bottom-0.5 after:h-0.5 after:scale-x-0 after:rounded-full after:bg-copper after:transition-transform after:duration-250 after:ease-selk hover:after:scale-x-100';
const action = 'relative inline-flex size-11 items-center justify-center rounded-full text-ink transition-colors hover:bg-ground';

// The cart badge pulses once when the count goes up (GSAP via useGsap: skipped under reduced motion).
const root = ref<HTMLElement | null>(null);
const badge = ref<HTMLElement | null>(null);
useGsap(root, ({ gsap }) => {
    watch(cartCount, (now, before) => {
        if (now > before && badge.value) gsap.fromTo(badge.value, { scale: 1 }, { scale: 1.15, duration: 0.125, yoyo: true, repeat: 1, ease: 'power1.out' });
    });
});
</script>

<template>
    <header ref="root" class="sticky top-0 z-40 border-b border-line bg-surface/95 shadow-header backdrop-blur-md">
        <div class="container-store flex h-16 items-center gap-4 md:h-18 lg:h-22 lg:gap-8">
            <Link :href="route('storefront.home')" class="shrink-0" :aria-label="site.name">
                <img
                    v-if="site.logo"
                    :src="site.logo"
                    :alt="logoAlt"
                    width="480"
                    height="194"
                    fetchpriority="high"
                    class="h-auto w-[115px] md:w-[140px] lg:w-[170px]"
                />
                <span v-else class="text-section text-ink">{{ site.name }}</span>
            </Link>

            <nav class="hidden items-center lg:flex" :aria-label="t('storefront.main_navigation')">
                <Link
                    v-for="item in nav.slice(0, 2)"
                    :key="item.href"
                    :href="item.href"
                    :class="[linkClass, item.active && 'text-copper-deep after:scale-x-100']"
                    :aria-current="item.active ? 'page' : undefined"
                >
                    {{ item.label }}
                </Link>
                <CategoriesMenu :categories="categories" :active="is('storefront.category', 'storefront.categories')" :link-class="linkClass" />
                <Link
                    v-for="item in nav.slice(2)"
                    :key="item.href"
                    :href="item.href"
                    :class="[linkClass, item.active && 'text-copper-deep after:scale-x-100']"
                    :aria-current="item.active ? 'page' : undefined"
                >
                    {{ item.label }}
                </Link>
            </nav>

            <div class="ms-auto flex items-center gap-1">
                <button type="button" :class="action" :aria-label="t('common.search')" @click="searchOpen = true">
                    <Icon name="search" class="size-5.5" />
                </button>

                <div class="hidden lg:block">
                    <AccountMenu v-if="user" :user="user" />
                    <Link v-else :href="route('login')" :class="action" :aria-label="t('common.login')">
                        <Icon name="user" class="size-5.5" />
                    </Link>
                </div>

                <Link :href="route('storefront.cart')" :class="action" :aria-label="t('storefront.cart_with_count', { count: cartCount })">
                    <Icon name="cart" class="size-5.5" />
                    <span
                        v-show="cartCount > 0"
                        ref="badge"
                        class="absolute -end-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-copper-strong px-1 text-xs leading-none font-bold text-white tabular-nums ring-2 ring-white"
                        aria-hidden="true"
                    >
                        {{ cartCount > 99 ? '99+' : cartCount }}
                    </span>
                </Link>

                <button type="button" :class="[action, 'lg:hidden']" :aria-label="t('common.menu')" :aria-expanded="mobileOpen" @click="mobileOpen = true">
                    <Icon name="menu" class="size-6" />
                </button>
            </div>
        </div>

        <MobileMenu v-model:open="mobileOpen" />
        <SearchOverlay v-model:open="searchOpen" />
    </header>
</template>
