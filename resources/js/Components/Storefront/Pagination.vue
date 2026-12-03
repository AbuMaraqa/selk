<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import Icon from '@/Components/Storefront/Icon.vue';
import { useTrans } from '@/Composables/useTrans';
import type { PaginationLink } from '@/types';

/**
 * His numbered pagination (spec 3.4): 44px squares, current in ink, chevrons that mirror in RTL, and a short window
 * of pages (1 … 4 5 6 … 22) instead of Laravel's ten-plus links. Built from the paginator's `links`
 * (works with both plain and API-resource paginators); page URLs keep every other query parameter (filters, sort).
 * A new page opens at the top (no preserve-scroll: keeping the offset left shoppers looking at the footer).
 */
const props = defineProps<{ links: PaginationLink[] }>();
const { t } = useTrans();

const prev = computed(() => props.links[0]);
const next = computed(() => props.links[props.links.length - 1]);
const numbered = computed(() => props.links.slice(1, -1).filter((l) => /^\d+$/.test(l.label)));
const current = computed(() => Number(numbered.value.find((l) => l.active)?.label ?? 1));
const last = computed(() => Math.max(1, ...numbered.value.map((l) => Number(l.label))));

/** Any page's URL with `page` swapped (the paginator only lists some pages). */
const sample = computed(() => props.links.find((l) => l.url)?.url ?? null);
function urlFor(page: number): string | null {
    if (!sample.value) return null;
    const url = new URL(sample.value, window.location.origin);
    url.searchParams.set('page', String(page));
    return url.pathname + url.search;
}

/** First, last, and the current page with its neighbours (near an edge: the first/last four); gaps become "…". */
const pages = computed<(number | null)[]>(() => {
    const total = last.value;
    const c = current.value;
    const keep = new Set([1, total, c - 1, c, c + 1]);
    if (c <= 3) [2, 3, 4].forEach((p) => keep.add(p));
    if (c >= total - 2) [total - 3, total - 2, total - 1].forEach((p) => keep.add(p));
    const sorted = [...keep].filter((p) => p >= 1 && p <= total).sort((a, b) => a - b);

    const out: (number | null)[] = [];
    sorted.forEach((p, i) => {
        const gap = i ? p - sorted[i - 1] : 1;
        if (gap === 2) out.push(p - 1); // a single hidden page: show it rather than "…"
        else if (gap > 2) out.push(null);
        out.push(p);
    });
    return out;
});

const item =
    'inline-flex h-11 min-w-11 items-center justify-center rounded-media border px-2 text-sm tabular-nums transition-colors duration-200';
const idle = `${item} border-line bg-surface text-ink hover:border-ink hover:bg-ink hover:text-white`;
</script>

<template>
    <nav v-if="last > 1" class="flex flex-wrap items-center justify-center gap-2" :aria-label="t('storefront.pagination')">
        <Link v-if="prev?.url" :href="prev.url" rel="prev" :class="idle" :aria-label="t('storefront.previous_page')">
            <Icon name="chevron" class="size-4.5 rotate-180 rtl:rotate-0" />
        </Link>
        <span v-else :class="[item, 'border-line text-line-strong']" aria-hidden="true"><Icon name="chevron" class="size-4.5 rotate-180 rtl:rotate-0" /></span>

        <template v-for="(page, i) in pages" :key="i">
            <span v-if="page === null" class="inline-flex h-11 w-6 items-end justify-center pb-2 text-muted" aria-hidden="true">…</span>
            <span v-else-if="page === current" :class="[item, 'border-ink bg-ink font-bold text-white']" aria-current="page">{{ page }}</span>
            <Link v-else :href="urlFor(page) ?? '#'" :class="idle" :aria-label="t('storefront.page_n', { page })">{{ page }}</Link>
        </template>

        <Link v-if="next?.url" :href="next.url" rel="next" :class="idle" :aria-label="t('storefront.next_page')">
            <Icon name="chevron" class="size-4.5 rtl:rotate-180" />
        </Link>
        <span v-else :class="[item, 'border-line text-line-strong']" aria-hidden="true"><Icon name="chevron" class="size-4.5 rtl:rotate-180" /></span>
    </nav>
</template>
