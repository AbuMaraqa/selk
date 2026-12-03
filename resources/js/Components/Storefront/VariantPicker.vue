<script setup lang="ts">
import ColorSwatches from '@/Components/Storefront/ColorSwatches.vue';
import { useTrans } from '@/Composables/useTrans';
import type { Image } from '@/types';

/** One control per variation attribute: colour swatches, buttons or a select (spec 3.6). */
defineProps<{
    attributes: { id: number; name: string; display_type: 'button' | 'select' | 'color'; terms: { id: number; name: string; color: string | null }[] }[];
    variants: { term_ids: number[]; image: Image | null }[];
    selected: Record<number, number | null>;
    isAvailable: (attributeId: number, termId: number) => boolean;
}>();
const emit = defineEmits<{ select: [attributeId: number, termId: number] }>();
const { t } = useTrans();
</script>

<template>
    <div class="space-y-6">
        <template v-for="attribute in attributes" :key="attribute.id">
            <ColorSwatches
                v-if="attribute.display_type === 'color'"
                :attribute="attribute"
                :variants="variants"
                :selected="selected[attribute.id] ?? null"
                :is-available="(termId) => isAvailable(attribute.id, termId)"
                @select="(termId) => emit('select', attribute.id, termId)"
            />

            <fieldset v-else>
                <legend class="mb-3 text-sm text-ink">
                    {{ attribute.name }}<template v-if="selected[attribute.id]">:
                        <span class="font-bold text-copper-deep">{{ attribute.terms.find((term) => term.id === selected[attribute.id])?.name }}</span>
                    </template>
                </legend>

                <div v-if="attribute.display_type === 'select'" class="relative max-w-xs">
                    <select
                        class="field appearance-none pe-10"
                        :value="selected[attribute.id] ?? ''"
                        :aria-label="attribute.name"
                        @change="emit('select', attribute.id, Number(($event.target as HTMLSelectElement).value))"
                    >
                        <option value="" disabled>{{ t('storefront.choose', { name: attribute.name }) }}</option>
                        <option v-for="term in attribute.terms" :key="term.id" :value="term.id" :disabled="!isAvailable(attribute.id, term.id)">{{ term.name }}</option>
                    </select>
                </div>

                <div v-else class="flex flex-wrap gap-2">
                    <button
                        v-for="term in attribute.terms"
                        :key="term.id"
                        type="button"
                        :aria-pressed="selected[attribute.id] === term.id"
                        :disabled="!isAvailable(attribute.id, term.id)"
                        :class="[
                            'inline-flex h-11 items-center justify-center rounded-control border px-4 text-sm font-medium transition-colors duration-200',
                            selected[attribute.id] === term.id ? 'border-ink bg-ink text-white' : 'border-line bg-surface text-ink hover:border-copper',
                            'disabled:cursor-not-allowed disabled:text-muted/60 disabled:line-through',
                        ]"
                        @click="emit('select', attribute.id, term.id)"
                    >
                        {{ term.name }}
                    </button>
                </div>
            </fieldset>
        </template>
    </div>
</template>
