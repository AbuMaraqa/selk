<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import SelkRose from '@/Components/Storefront/SelkRose.vue';
import type { SharedProps } from '@/types';

/** Split auth layout inside the storefront: form card + ink brand panel with the wire rose. */
defineProps<{ title: string; subtitle?: string }>();
const page = usePage<SharedProps>();
</script>

<template>
    <div class="container-store py-10 lg:py-16">
        <div class="mx-auto grid max-w-5xl overflow-hidden rounded-card border border-line bg-surface lg:grid-cols-2">
            <div class="p-7 sm:p-10">
                <h1 class="text-2xl font-bold text-ink sm:text-3xl">{{ title }}</h1>
                <p v-if="subtitle" class="mt-2 text-muted">{{ subtitle }}</p>
                <div class="mt-8"><slot /></div>
            </div>
            <div class="hidden flex-col justify-between bg-ink p-10 text-white lg:flex">
                <SelkRose class="h-24 w-auto self-start text-copper-soft" />
                <div>
                    <p class="text-band text-white">{{ page.props.site.name }}</p>
                    <p class="mt-3 text-on-ink">{{ page.props.site.tagline }}</p>
                </div>
            </div>
        </div>
    </div>
</template>
