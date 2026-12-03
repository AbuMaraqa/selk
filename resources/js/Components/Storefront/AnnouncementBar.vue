<script setup lang="ts">
import { useLocale } from '@/Composables/useLocale';
import { useTrans } from '@/Composables/useTrans';

/** Ink strip above the header (his `.selk-bar`): the custom-orders line, and the language links at lg+. Not sticky. */
const { t } = useTrans();
const { current, available } = useLocale();
</script>

<template>
    <div class="bg-ink text-ground">
        <div class="container-store relative flex min-h-9 items-center justify-center py-2 text-xs md:py-2.5 md:text-caption">
            <p class="text-center">{{ t('storefront.announcement') }}</p>
            <nav
                v-if="available.length > 1"
                class="absolute inset-y-0 end-6 hidden items-center gap-2 lg:flex"
                :aria-label="t('common.language')"
            >
                <template v-for="(locale, i) in available" :key="locale.code">
                    <span v-if="i > 0" class="text-on-ink-faint" aria-hidden="true">|</span>
                    <a
                        :href="locale.url"
                        :lang="locale.code"
                        :hreflang="locale.code"
                        :aria-current="locale.code === current ? 'true' : undefined"
                        :class="locale.code === current ? 'font-bold text-white' : 'text-on-ink hover:text-white'"
                    >
                        {{ locale.native }}
                    </a>
                </template>
            </nav>
        </div>
    </div>
</template>
