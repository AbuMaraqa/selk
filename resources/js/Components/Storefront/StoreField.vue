<script setup lang="ts">
defineOptions({ inheritAttrs: false });

/** Labelled form field (spec 3.8): his 10px-radius input, copper focus ring, inline error tied by aria-describedby. */
const model = defineModel<string | null>({ required: true });
defineProps<{ id: string; label: string; error?: string; textarea?: boolean; required?: boolean; class?: string }>();
</script>

<template>
    <div :class="$props.class">
        <label :for="id" class="mb-1.5 block text-sm font-medium text-ink">
            {{ label }}<span v-if="required" class="text-copper-deep" aria-hidden="true"> *</span>
        </label>
        <textarea
            v-if="textarea"
            :id="id"
            v-model="model"
            rows="3"
            v-bind="$attrs"
            :aria-invalid="!!error"
            :aria-describedby="error ? `${id}-error` : undefined"
            :class="['field h-auto min-h-28 py-3', error && 'border-danger']"
        />
        <input
            v-else
            :id="id"
            v-model="model"
            v-bind="$attrs"
            :required="required"
            :aria-invalid="!!error"
            :aria-describedby="error ? `${id}-error` : undefined"
            :class="['field', error && 'border-danger']"
        />
        <p v-if="error" :id="`${id}-error`" class="mt-1.5 text-sm text-danger">{{ error }}</p>
    </div>
</template>
