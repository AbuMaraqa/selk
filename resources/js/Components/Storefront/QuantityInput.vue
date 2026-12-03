<script setup lang="ts">
import Icon from '@/Components/Storefront/Icon.vue';
import { useTrans } from '@/Composables/useTrans';

/** − qty + stepper (44px buttons, tabular figures). `size` md = 52px tall (product page), sm = 44px (cart). */
const model = defineModel<number>({ required: true });
const props = withDefaults(defineProps<{ min?: number; max?: number; disabled?: boolean; size?: 'sm' | 'md' }>(), { min: 1, max: 999, disabled: false, size: 'md' });
const emit = defineEmits<{ commit: [value: number] }>();
const { t } = useTrans();

function set(value: number): void {
    const clamped = Math.min(props.max, Math.max(props.min, Number.isFinite(value) ? Math.round(value) : props.min));
    model.value = clamped;
    emit('commit', clamped);
}
const step = 'inline-flex size-11 shrink-0 items-center justify-center rounded-control text-ink hover:bg-ground disabled:opacity-40 disabled:hover:bg-transparent';
</script>

<template>
    <div :class="['inline-flex items-center justify-between rounded-control border border-line bg-surface', size === 'md' ? 'h-13 w-32' : 'h-11 w-30', disabled && 'opacity-50']">
        <button type="button" :class="step" :disabled="disabled || model <= min" :aria-label="t('storefront.decrease_quantity')" @click="set(model - 1)">
            <Icon name="minus" class="size-4" />
        </button>
        <input
            :value="model"
            type="number"
            inputmode="numeric"
            :min="min"
            :max="max"
            :disabled="disabled"
            :aria-label="t('storefront.quantity')"
            class="w-10 border-0 bg-transparent p-0 text-center text-base font-bold tabular-nums focus:ring-0 [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none"
            @change="set(Number(($event.target as HTMLInputElement).value))"
        />
        <button type="button" :class="step" :disabled="disabled || model >= max" :aria-label="t('storefront.increase_quantity')" @click="set(model + 1)">
            <Icon name="plus" class="size-4" />
        </button>
    </div>
</template>
