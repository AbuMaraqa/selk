<script setup lang="ts">
import Icon from '@/Components/Storefront/Icon.vue';
import SelkRose from '@/Components/Storefront/SelkRose.vue';
import { useTrans } from '@/Composables/useTrans';

/** His three promises, on white cards overlapping the hero's bottom edge (spec 3.3.3). Not interactive: no hover. */
const { t } = useTrans();
const features = [
    { key: 'feature_handmade', icon: null },
    { key: 'feature_packaging', icon: 'box' },
    { key: 'feature_custom', icon: 'pen' },
] as const;
</script>

<template>
    <section class="container-store relative z-10 -mt-7 md:-mt-10 lg:-mt-13" :aria-label="t('storefront.features_label')">
        <ul class="grid gap-3 md:grid-cols-3 md:gap-5">
            <li
                v-for="feature in features"
                :key="feature.key"
                class="flex items-start gap-3.5 rounded-card border border-line bg-surface p-5 shadow-card md:block lg:p-6"
            >
                <span class="flex size-13 shrink-0 items-center justify-center rounded-media bg-ground text-copper-deep">
                    <SelkRose v-if="!feature.icon" class="h-6 w-auto" />
                    <Icon v-else :name="feature.icon" class="size-6" />
                </span>
                <div>
                    <h2 class="text-base font-bold text-ink md:mt-4">{{ t(`storefront.${feature.key}`) }}</h2>
                    <p class="mt-1 text-sm leading-[1.8] text-muted">{{ t(`storefront.${feature.key}_text`) }}</p>
                </div>
            </li>
        </ul>
    </section>
</template>
