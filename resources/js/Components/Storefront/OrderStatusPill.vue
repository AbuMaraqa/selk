<script setup lang="ts">
import { useTrans } from '@/Composables/useTrans';

/** Order status as a small pill; semantic colours only for done (success) and cancelled (danger). */
defineProps<{ status: string }>();
const { t } = useTrans();

const tones: Record<string, string> = {
    pending: 'bg-brand-50 text-copper-deep border-brand-200',
    confirmed: 'bg-ground text-ink border-line-strong',
    processing: 'bg-ground text-ink border-line-strong',
    shipped: 'bg-ground text-ink border-line-strong',
    completed: 'bg-success/10 text-success border-success/20',
    cancelled: 'bg-danger/8 text-danger border-danger/20',
};
</script>

<template>
    <span :class="['inline-flex rounded-full border px-2.5 py-1 text-xs font-bold', tones[status] ?? 'border-line bg-ground text-muted']">
        {{ t(`orders.status_${status}`) }}
    </span>
</template>
