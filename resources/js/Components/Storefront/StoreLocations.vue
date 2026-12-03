<script setup lang="ts">
import { computed, ref } from 'vue';
import SocialIcon from '@/Components/Storefront/SocialIcon.vue';
import { useTrans } from '@/Composables/useTrans';
import type { StoreLocation } from '@/types';

/**
 * Store locations with one Google Maps embed: picking a location moves the map.
 * `tone` adapts the list to the dark footer or a light page.
 */
const props = withDefaults(defineProps<{ locations: StoreLocation[]; tone?: 'dark' | 'light' }>(), { tone: 'light' });
const { t } = useTrans();
const active = ref(0);
const current = computed(() => props.locations[active.value] ?? props.locations[0]);
const dark = computed(() => props.tone === 'dark');
</script>

<template>
    <div v-if="locations.length" class="grid gap-5 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
        <ul class="grid content-start gap-3" :aria-label="t('storefront.our_branches')">
            <li v-for="(location, index) in locations" :key="index">
                <div
                    :class="[
                        'flex gap-3 rounded-media p-4 border transition',
                        dark
                            ? index === active ? 'bg-surface/10 ring-white/25' : 'ring-white/10 hover:bg-surface/5'
                            : index === active ? 'bg-brand-50 border-copper' : 'bg-surface border-line hover:border-copper',
                    ]"
                >
                    <SocialIcon name="pin" :class="['mt-0.5 size-5 shrink-0', dark ? 'text-copper-soft' : 'text-copper-deep']" />
                    <div class="min-w-0 flex-1">
                        <button
                            type="button"
                            :aria-pressed="index === active"
                            :class="['text-start text-base font-bold', dark ? 'text-white' : 'text-ink']"
                            @click="active = index"
                        >
                            {{ location.name }}
                        </button>
                        <p :class="['mt-1 text-sm leading-relaxed', dark ? 'text-line-strong' : 'text-muted']">{{ location.address }}</p>
                        <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm font-bold">
                            <button
                                v-if="locations.length > 1"
                                type="button"
                                :class="dark ? 'text-copper-soft hover:text-white' : 'text-copper-deep hover:underline'"
                                @click="active = index"
                            >
                                {{ t('storefront.show_on_map') }}
                            </button>
                            <a :href="location.directions" target="_blank" rel="noopener" :class="dark ? 'text-copper-soft hover:text-white' : 'text-copper-deep hover:underline'">
                                {{ t('storefront.directions') }}
                            </a>
                        </div>
                    </div>
                </div>
            </li>
        </ul>

        <div :class="['overflow-hidden rounded-card border', dark ? 'border-white/10' : 'border-line']">
            <iframe
                :key="current.map_embed"
                :src="current.map_embed"
                :title="t('storefront.map_of', { name: current.name ?? '' })"
                class="block h-72 w-full border-0 sm:h-80"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                allowfullscreen
            />
        </div>
    </div>
</template>
