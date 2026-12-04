<script setup lang="ts">
import { computed } from 'vue';
import Breadcrumbs from '@/Components/Storefront/Breadcrumbs.vue';
import { useTrans } from '@/Composables/useTrans';

/**
 * Page title block (his shop header, spec 3.4): breadcrumb, H1 with the 48×3 copper rule, optional muted
 * description. `plain` sits on the white page above a hairline; `ground` is a full-width warm band (legal pages).
 * `crumbs` are the trail after "Home"; the last one is the current page (defaults to the title).
 * `contentLang` marks the title/description when they are catalogue text in a fallback language.
 */
const props = withDefaults(
    defineProps<{ title: string; description?: string | null; crumbs?: { name: string; url?: string }[]; tone?: 'plain' | 'ground'; breadcrumb?: boolean; contentLang?: string }>(),
    { description: null, crumbs: undefined, tone: 'plain', breadcrumb: true, contentLang: undefined },
);
const { t } = useTrans();
const trail = computed(() => [{ name: t('common.home'), url: route('storefront.home') }, ...(props.crumbs ?? [{ name: props.title }])]);
</script>

<template>
    <div :class="tone === 'ground' ? 'bg-ground' : ''">
        <div :class="['container-store', tone === 'ground' ? 'py-10 md:py-14' : 'pt-8 lg:pt-10']">
            <div :class="tone === 'plain' ? 'border-b border-line pb-6' : ''">
                <Breadcrumbs v-if="breadcrumb" :items="trail" />
                <h1 :lang="contentLang" class="rule-copper-page mt-2.5 text-page text-ink">{{ title }}</h1>
                <p v-if="description" :lang="contentLang" class="mt-3.5 max-w-[68ch] leading-[1.9] text-muted">{{ description }}</p>
                <slot />
            </div>
        </div>
    </div>
</template>
