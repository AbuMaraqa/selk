<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

/**
 * Section title with his 44×3 copper rule, optional subtitle, and the "tools" at the end: the "view all" pill
 * and (via the `tools` slot) the rail arrows. Spec 3.3.4.
 */
withDefaults(defineProps<{ title: string; subtitle?: string; link?: string; linkLabel?: string; as?: 'h2' | 'h3' }>(), {
    subtitle: undefined,
    link: undefined,
    linkLabel: undefined,
    as: 'h2',
});
</script>

<template>
    <div class="flex items-center justify-between gap-4 md:flex-wrap md:items-end">
        <div class="min-w-0">
            <component :is="as" class="rule-copper text-section text-ink">{{ title }}</component>
            <p v-if="subtitle" class="mt-2 max-w-[62ch] text-sm text-muted">{{ subtitle }}</p>
        </div>
        <div v-if="link || $slots.tools" class="flex shrink-0 items-center gap-3">
            <Link
                v-if="link"
                :href="link"
                class="inline-flex h-9 items-center rounded-full border border-line bg-surface px-3.5 text-caption font-medium text-ink transition-colors duration-200 hover:border-copper hover:text-copper-deep md:h-10 md:px-4 md:text-sm"
            >
                {{ linkLabel }}
            </Link>
            <slot name="tools" />
        </div>
    </div>
</template>
