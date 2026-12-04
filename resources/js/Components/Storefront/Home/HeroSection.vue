<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import Icon from '@/Components/Storefront/Icon.vue';
import { useGsap } from '@/Composables/useMotion';
import { useTrans } from '@/Composables/useTrans';

/**
 * His full-bleed hero (spec 3.3.2): photo with rounded bottom corners, ground-soft scrim, copper rule, H1, one CTA.
 * The scrim and the text block sit on the PHYSICAL left on purpose: they follow the photo (subject at the right),
 * not the reading direction. Entrance motion once (rule, then H1 + CTA); nothing under reduced motion.
 */
defineProps<{ title: string; subtitle: string; image: { src: string; srcset: string } | null }>();
const { t } = useTrans();
const root = ref<HTMLElement | null>(null);

useGsap(root, ({ gsap }) => {
    gsap.timeline({ defaults: { ease: 'power2.out' } })
        .from('[data-hero-rule]', { scaleX: 0, duration: 0.3 })
        .from('[data-hero-fade]', { autoAlpha: 0, y: 12, duration: 0.4, stagger: 0.08 });
});
</script>

<template>
    <section
        ref="root"
        class="relative isolate flex min-h-[27.5rem] items-center overflow-hidden rounded-b-[2rem] bg-ground md:min-h-[31.25rem] md:rounded-b-[3.5rem] lg:min-h-[37.5rem] lg:rounded-b-[5rem]"
    >
        <img
            v-if="image"
            :src="image.src"
            :srcset="image.srcset"
            sizes="100vw"
            alt=""
            fetchpriority="high"
            decoding="async"
            class="absolute inset-0 -z-20 size-full object-cover object-center"
        />
        <div class="hero-scrim absolute inset-0 -z-10" aria-hidden="true" />

        <div class="container-store grid py-9 md:py-11 lg:py-14 ltr:justify-items-start rtl:justify-items-end">
            <div class="w-full text-start md:max-w-[50%] lg:max-w-[34rem]">
                <span data-hero-rule class="block h-1 w-14 rounded-full bg-copper ltr:origin-left rtl:origin-right" aria-hidden="true" />
                <h1 data-hero-fade class="mt-5 text-display text-ink">{{ title }}</h1>
                <p v-if="subtitle" data-hero-fade class="mt-4 max-w-[30rem] text-lg text-muted">{{ subtitle }}</p>
                <div data-hero-fade class="mt-6">
                    <Link :href="route('storefront.shop')" class="btn-primary h-13 px-8 text-base">
                        {{ t('storefront.hero_cta') }}
                        <Icon name="arrow" class="size-5 rtl:-scale-x-100" />
                    </Link>
                </div>
            </div>
        </div>
    </section>
</template>
