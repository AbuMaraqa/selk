<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import SelkRose from '@/Components/Storefront/SelkRose.vue';
import SocialIcon from '@/Components/Storefront/SocialIcon.vue';
import { useTrans } from '@/Composables/useTrans';
import type { SharedProps } from '@/types';

/** Ink footer (his `.selk-footer`, spec 3.10): brand, shop links, info links, custom-order WhatsApp CTA. */
const page = usePage<SharedProps>();
const { t } = useTrans();
const site = computed(() => page.props.site);
const categories = computed(() => (page.props.nav_categories ?? []).slice(0, 6));
const socials = computed(() => Object.entries(site.value.social ?? {}));
const year = new Date().getFullYear();
/** "+972598355419" → "0598355419" (how customers here dial and read it). */
const display = (number: string) => number.replace(/^\+97[02]/, '0');

/** Info links render only when their route exists. */
const info = computed(() =>
    [
        { name: 'storefront.about', label: t('storefront.about_us') },
        { name: 'storefront.contact', label: t('storefront.contact_us') },
        { name: 'storefront.returns', label: t('storefront.returns_title') },
        { name: 'storefront.terms', label: t('storefront.terms_title') },
        { name: 'storefront.privacy', label: t('storefront.privacy_title') },
    ]
        .filter((link) => route().has(link.name))
        .map((link) => ({ ...link, href: route(link.name) })),
);
const whatsappUrl = computed(() => (site.value.whatsapp ? `https://wa.me/${site.value.whatsapp}?text=${encodeURIComponent(t('storefront.whatsapp_message_general'))}` : null));
const link = 'text-on-ink transition-colors hover:text-copper-soft';
</script>

<template>
    <footer class="bg-ink text-sm leading-[1.9] text-on-ink">
        <div class="container-store grid grid-cols-2 gap-x-5 gap-y-8 pt-16 pb-12 md:gap-x-12 md:gap-y-10 lg:grid-cols-[1.5fr_1fr_1fr_1.2fr]">
            <div class="col-span-full lg:col-span-1">
                <Link :href="route('storefront.home')" class="inline-flex items-center gap-2.5 text-section leading-none text-white">
                    <SelkRose class="h-8 w-auto text-copper-soft" />
                    {{ site.name }}
                </Link>
                <p class="mt-4 max-w-[36ch] text-on-ink-muted">{{ t('storefront.footer_about') }}</p>
                <div v-if="socials.length" class="mt-4 flex gap-1">
                    <a v-for="[network, url] in socials" :key="network" :href="url" target="_blank" rel="noopener" :aria-label="network" :class="[link, 'inline-flex size-9 items-center justify-center']">
                        <SocialIcon :name="network" class="size-4.5" />
                    </a>
                </div>
            </div>

            <nav :aria-labelledby="'footer-shop'">
                <h2 id="footer-shop" class="mb-4 text-base font-bold text-white">{{ t('storefront.footer_shop_title') }}</h2>
                <ul class="grid gap-2">
                    <li><Link :href="route('storefront.shop')" :class="link">{{ t('storefront.all_products') }}</Link></li>
                    <li v-for="category in categories" :key="category.id"><Link :href="category.url" :class="link">{{ category.name }}</Link></li>
                </ul>
            </nav>

            <nav :aria-labelledby="'footer-info'">
                <h2 id="footer-info" class="mb-4 text-base font-bold text-white">{{ t('storefront.footer_info_title') }}</h2>
                <ul class="grid gap-2">
                    <li v-for="item in info" :key="item.name"><Link :href="item.href" :class="link">{{ item.label }}</Link></li>
                </ul>
            </nav>

            <div class="col-span-full lg:col-span-1">
                <h2 class="mb-4 text-base font-bold text-white">{{ t('storefront.footer_custom_title') }}</h2>
                <p class="max-w-[40ch]">{{ t('storefront.footer_custom_text') }}</p>
                <a v-if="whatsappUrl" :href="whatsappUrl" target="_blank" rel="noopener" class="btn-whatsapp mt-4 h-12 px-5">
                    <SocialIcon name="whatsapp" class="size-5" />
                    {{ t('storefront.whatsapp_us') }}
                </a>
                <ul v-if="site.phone_lines.length" class="mt-4 grid gap-1">
                    <li v-for="line in site.phone_lines" :key="line.number">
                        <a :href="`tel:${line.number}`" :class="[link, 'block']">
                            <span v-if="line.label" class="block text-caption text-on-ink-muted">{{ line.label }}</span>
                            <bdi dir="ltr" class="font-bold tabular-nums">{{ display(line.number) }}</bdi>
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <div class="border-t border-white/7 bg-ink-deep">
            <!-- Extra room so the fixed WhatsApp button (start-5, bottom-5) never covers the copyright line. -->
            <p class="container-store pt-4 pb-24 text-center text-caption text-on-ink-faint md:pb-4 md:ps-24 md:text-start">
                © {{ year }} {{ site.name }}<template v-if="site.tagline"> — {{ site.tagline }}</template>. {{ t('storefront.rights') }}
            </p>
        </div>
    </footer>
</template>
