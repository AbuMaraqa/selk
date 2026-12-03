<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { useTrans } from '@/Composables/useTrans';

/** Inline product search (404 page): field + "بحث" button, submits to the shop with `q`. */
const { t } = useTrans();
const params = new URLSearchParams(typeof window !== 'undefined' ? window.location.search : '');
const q = ref(params.get('q') ?? '');

function submit(): void {
    const term = q.value.trim();
    router.get(route('storefront.shop'), term ? { q: term } : {});
}
</script>

<template>
    <form role="search" class="flex w-full gap-2" @submit.prevent="submit">
        <label for="site-search" class="sr-only">{{ t('common.search') }}</label>
        <input id="site-search" v-model="q" type="search" maxlength="100" enterkeyhint="search" :placeholder="t('common.search_placeholder')" class="field min-w-0 flex-1" />
        <button type="submit" class="btn-primary h-12 shrink-0 px-6 shadow-none">{{ t('storefront.search') }}</button>
    </form>
</template>
