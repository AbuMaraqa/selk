<script setup lang="ts">
import QuantityInput from '@/Components/Storefront/QuantityInput.vue';

/** Quantity stepper + "إضافة إلى السلة" (spec 3.6). The page owns the request; this is the control row.
 *  While adding, the button stays focusable (aria-disabled) so keyboard focus is not lost. */
const quantity = defineModel<number>('quantity', { required: true });
defineProps<{ max: number; disabled: boolean; adding: boolean; label: string }>();
const emit = defineEmits<{ add: [] }>();
</script>

<template>
    <div class="flex gap-3">
        <QuantityInput v-model="quantity" :max="max" :disabled="disabled" />
        <button
            type="button"
            class="btn-primary h-13 flex-1 text-base aria-disabled:cursor-progress"
            :disabled="disabled"
            :aria-disabled="adding || undefined"
            :aria-busy="adding"
            @click="!adding && emit('add')"
        >
            <span v-if="adding" class="size-4 animate-spin rounded-full border-2 border-white border-e-transparent" aria-hidden="true" />
            {{ label }}
        </button>
    </div>
</template>
