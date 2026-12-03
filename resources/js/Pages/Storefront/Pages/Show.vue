<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import PageHeader from '@/Components/Storefront/PageHeader.vue';
import SelkRose from '@/Components/Storefront/SelkRose.vue';
import { useLocale } from '@/Composables/useLocale';
import { useTrans } from '@/Composables/useTrans';

/** Returns / terms / privacy (spec 3.11): ground header band with the last update, then plain prose (68ch). */
const props = defineProps<{ page: { title: string; body: string; updated_at: string | null } }>();
const { t } = useTrans();
const { current } = useLocale();

const updated = computed(() => {
    if (!props.page.updated_at) return null;
    const date = new Date(props.page.updated_at);
    return Number.isNaN(date.getTime()) ? null : new Intl.DateTimeFormat(`${current.value}-u-nu-latn`, { dateStyle: 'long' }).format(date);
});
const empty = computed(() => !props.page.body.replace(/<[^>]*>/g, '').trim());
</script>

<template>
    <div>
        <PageHeader :title="page.title" tone="ground">
            <p v-if="updated" class="mt-3 text-caption text-muted">{{ t('storefront.last_updated', { date: updated }) }}</p>
        </PageHeader>

        <div class="container-store py-12">
            <div v-if="empty" class="flex flex-col items-center py-8 text-center">
                <SelkRose class="h-16 w-auto text-copper opacity-55" />
                <p class="mt-4 text-ink">{{ t('storefront.page_updating') }}</p>
                <Link :href="route('storefront.home')" class="btn-secondary mt-6">{{ t('common.home') }}</Link>
            </div>
            <!-- Sanitized server-side (App\Support\RichText::clean in PageController::legal). -->
            <article v-else class="rich-text" v-html="page.body" />
        </div>
    </div>
</template>
