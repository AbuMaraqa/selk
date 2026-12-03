<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import Icon from '@/Components/Storefront/Icon.vue';
import { useDebounce } from '@/Composables/useDebounce';
import { useTrans } from '@/Composables/useTrans';

/**
 * Full-screen search on the white page: a big underlined field and live suggestions (products with thumbnail +
 * price, matching categories).
 */
interface Suggestions {
    products: { id: number; name: string; url: string; image: string | null; price: string }[];
    categories: { id: number; name: string; url: string }[];
    all_url: string;
}

const open = defineModel<boolean>('open', { required: true });
const { t } = useTrans();
const input = ref<HTMLInputElement | null>(null);
const q = ref('');
const loading = ref(false);
const results = ref<Suggestions | null>(null);
let controller: AbortController | null = null;

const fetchSuggestions = useDebounce(async (term: string) => {
    controller?.abort();
    if (term.length < 2) {
        results.value = null;
        loading.value = false;
        return;
    }
    controller = new AbortController();
    try {
        const response = await fetch(`${route('storefront.search.suggest')}?q=${encodeURIComponent(term)}`, {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        });
        if (response.ok) results.value = await response.json();
    } catch {
        /* aborted or offline — keep previous results */
    } finally {
        loading.value = false;
    }
}, 250);

watch(q, (term) => {
    loading.value = term.trim().length >= 2;
    fetchSuggestions(term.trim());
});

watch(open, async (value) => {
    document.documentElement.classList.toggle('overflow-hidden', value);
    if (!value) return;
    await nextTick();
    input.value?.focus();
});

const off = router.on('start', () => (open.value = false));
onBeforeUnmount(() => {
    off();
    controller?.abort();
    document.documentElement.classList.remove('overflow-hidden');
});

function submit(): void {
    const term = q.value.trim();
    if (term) router.get(route('storefront.shop'), { q: term });
}
</script>

<template>
    <Teleport to="body">
        <Transition enter-active-class="transition-opacity duration-200" enter-from-class="opacity-0" leave-active-class="transition-opacity duration-150" leave-to-class="opacity-0">
            <div v-if="open" class="fixed inset-0 z-[120] overflow-y-auto bg-surface text-ink" role="dialog" aria-modal="true" :aria-label="t('common.search')" @keydown.esc="open = false">
                <button type="button" class="fixed end-5 top-5 inline-flex size-12 items-center justify-center rounded-full text-muted hover:bg-ground hover:text-ink" :aria-label="t('common.close')" @click="open = false">
                    <Icon name="close" class="size-7" />
                </button>

                <div class="mx-auto w-full max-w-4xl px-5 pt-[18vh] pb-16">
                    <form role="search" class="flex items-center gap-4 border-b-2 border-line pb-4 focus-within:border-copper" @submit.prevent="submit">
                        <label for="overlay-search" class="sr-only">{{ t('common.search') }}</label>
                        <input
                            id="overlay-search"
                            ref="input"
                            v-model="q"
                            type="search"
                            maxlength="100"
                            autocomplete="off"
                            enterkeyhint="search"
                            :placeholder="t('common.search_placeholder')"
                            class="min-w-0 flex-1 border-0 bg-transparent p-0 text-2xl font-medium text-ink placeholder:text-muted/70 focus:ring-0 focus:outline-none sm:text-4xl"
                        />
                        <button type="submit" class="inline-flex size-14 shrink-0 items-center justify-center rounded-full bg-copper-strong text-white transition-colors hover:bg-copper-deep" :aria-label="t('common.search')">
                            <span v-if="loading" class="size-5 animate-spin rounded-full border-2 border-white border-e-transparent" aria-hidden="true" />
                            <Icon v-else name="search" class="size-6" />
                        </button>
                    </form>

                    <div v-if="results" class="mt-10" aria-live="polite">
                        <div v-if="results.categories.length" class="mb-8 flex flex-wrap gap-2">
                            <Link v-for="c in results.categories" :key="c.id" :href="c.url" class="chip">{{ c.name }}</Link>
                        </div>

                        <ul v-if="results.products.length" class="grid gap-2 sm:grid-cols-2">
                            <li v-for="p in results.products" :key="p.id">
                                <Link :href="p.url" class="group flex items-center gap-4 rounded-media p-2.5 transition-colors hover:bg-ground">
                                    <span class="size-16 shrink-0 overflow-hidden rounded-media border border-line bg-ground">
                                        <img v-if="p.image" :src="p.image" alt="" class="size-full object-contain p-1" loading="lazy" />
                                    </span>
                                    <span class="min-w-0">
                                        <span class="line-clamp-2 text-sm leading-snug font-bold group-hover:text-copper-deep">{{ p.name }}</span>
                                        <span class="mt-1 block text-sm font-bold text-ink tabular-nums" dir="ltr">{{ p.price }}</span>
                                    </span>
                                </Link>
                            </li>
                        </ul>
                        <p v-else class="text-center text-muted">{{ t('common.no_results') }}</p>

                        <div v-if="results.products.length" class="mt-8 text-center">
                            <Link :href="results.all_url" class="btn-secondary h-12 px-6">
                                {{ t('storefront.view_all_results') }}
                                <Icon name="arrow" class="size-4 rtl:-scale-x-100" />
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
