<script setup lang="ts">
import { ref } from 'vue';
import FormField from '@/Components/Forms/FormField.vue';
import RichTextEditor from '@/Components/Forms/RichTextEditor.vue';
import { useTrans } from '@/Composables/useTrans';

type Localized = Record<string, string>;
type PageForm = { title: Localized; body: Localized };
type PageMeta = { updated_at: string | null; url: string };

/** Returns / terms / privacy: title + rich body per public language (Hebrew falls back to Arabic when empty). */
const model = defineModel<Record<string, PageForm>>({ required: true });
defineProps<{ meta: Record<string, PageMeta>; locales: string[] }>();
const { t } = useTrans();

const keys = ['returns', 'terms', 'privacy'] as const;
const active = ref<(typeof keys)[number]>('returns');
const dirFor = (l: string) => (l === 'en' ? 'ltr' : 'rtl');
</script>

<template>
    <div class="grid gap-5">
        <p class="text-sm text-muted-foreground">{{ t('admin.legal_pages_help') }}</p>

        <div class="flex flex-wrap gap-2" role="tablist">
            <button
                v-for="key in keys"
                :key="key"
                type="button"
                role="tab"
                :aria-selected="active === key"
                :class="['kt-btn kt-btn-sm', active === key ? 'kt-btn-primary' : 'kt-btn-outline']"
                @click="active = key"
            >
                {{ t(`admin.legal_${key}`) }}
            </button>
        </div>

        <template v-for="key in keys" :key="key">
            <div v-show="active === key" class="grid gap-5" role="tabpanel">
                <div class="flex flex-wrap items-center gap-3 text-sm text-muted-foreground">
                    <span v-if="meta[key]?.updated_at">{{ t('admin.page_updated_at') }}: <span dir="ltr">{{ meta[key].updated_at }}</span></span>
                    <a :href="meta[key]?.url" target="_blank" rel="noopener" class="text-primary hover:underline">{{ t('admin.view_page') }}</a>
                </div>
                <div v-for="l in locales" :key="`${key}-${l}`" class="grid gap-4 rounded-lg border border-border p-4">
                    <FormField :id="`lp-${key}-title-${l}`" :label="`${t('admin.page_title')} (${l})`" :error-key="`pages.${key}.title.${l}`" :required="l === 'ar'">
                        <input :id="`lp-${key}-title-${l}`" v-model="model[key].title[l]" class="kt-input" :dir="dirFor(l)" maxlength="120" />
                    </FormField>
                    <FormField :id="`lp-${key}-body-${l}`" :label="`${t('admin.page_body')} (${l})`" :error-key="`pages.${key}.body.${l}`" optional>
                        <RichTextEditor :id="`lp-${key}-body-${l}`" v-model="model[key].body[l]" min-height="lg" />
                    </FormField>
                </div>
            </div>
        </template>
    </div>
</template>
