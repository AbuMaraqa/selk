<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useTrans } from '@/Composables/useTrans';

/** Breadcrumb trail (spec 3.4): caption size, "/" separators, the last item is the current page. */
defineProps<{ items: { name: string; url?: string }[] }>();
const { t } = useTrans();
</script>

<template>
    <nav :aria-label="t('storefront.breadcrumb')" class="text-caption text-muted">
        <ol class="flex flex-wrap items-center">
            <li v-for="(crumb, i) in items" :key="i" class="flex min-w-0 items-center">
                <span v-if="i > 0" class="mx-2" aria-hidden="true">/</span>
                <Link v-if="crumb.url && i < items.length - 1" :href="crumb.url" class="transition-colors hover:text-copper-deep">{{ crumb.name }}</Link>
                <span v-else class="line-clamp-1 text-ink" aria-current="page">{{ crumb.name }}</span>
            </li>
        </ol>
    </nav>
</template>
