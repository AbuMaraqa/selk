<script setup lang="ts">
import QuantityInput from '@/Components/Storefront/QuantityInput.vue';

/** Quantity stepper + "إضافة إلى السلة" (spec 3.6). The page owns the request; this is the control row. */
const quantity = defineModel<number>('quantity', { required: true });
defineProps<{ max: number; disabled: boolean; adding: boolean; label: string }>();
const emit = defineEmits<{ add: [] }>();
</script>

<template>
    <div class="flex gap-3">
        <QuantityInput v-model="quantity" :max="max" :disabled="disabled" />
        <button type="button" class="btn-primary h-13 flex-1 text-base" :disabled="disabled || adding" :aria-busy="adding" @click="emit('add')">
            <span v-if="adding" class="size-4 animate-spin rounded-full border-2 border-white border-e-transparent" aria-hidden="true" />
            {{ label }}
        </button>
    </div>
</template>
