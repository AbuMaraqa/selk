<script setup lang="ts">
import Icon from '@/Components/Storefront/Icon.vue';
import { useTrans } from '@/Composables/useTrans';

/** Previous / next buttons for a ScrollRail, shown in the section heading at md+ and only when the rail overflows. */
defineProps<{ rail: { prev: () => void; next: () => void; atStart: boolean; atEnd: boolean; overflowing: boolean } | null }>();
const { t } = useTrans();
const button =
    'inline-flex size-11 items-center justify-center rounded-full border border-line bg-surface text-ink shadow-card transition-colors duration-200 ' +
    'hover:border-copper hover:text-copper disabled:cursor-default disabled:opacity-35 disabled:hover:border-line disabled:hover:text-ink';
</script>

<template>
    <div v-if="rail?.overflowing" class="hidden gap-2 md:flex">
        <button type="button" :class="button" :disabled="rail.atStart" :aria-label="t('storefront.scroll_prev')" @click="rail.prev()">
            <Icon name="chevron" class="size-5 rotate-180 rtl:rotate-0" />
        </button>
        <button type="button" :class="button" :disabled="rail.atEnd" :aria-label="t('storefront.scroll_next')" @click="rail.next()">
            <Icon name="chevron" class="size-5 rtl:rotate-180" />
        </button>
    </div>
</template>
