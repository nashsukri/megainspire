<script setup>
/**
 * Accessible form field wrapper: label, required marker, hint and error message.
 * The slot receives { id, describedby, invalid } to bind onto the control.
 */
import { computed } from 'vue';
import { useTrans } from '@/composables/useTrans';

const props = defineProps({
    id: { type: String, required: true },
    label: { type: String, required: true },
    error: { type: String, default: null },
    hint: { type: String, default: null },
    required: { type: Boolean, default: false },
    hideLabel: { type: Boolean, default: false },
});

const { t } = useTrans();
const describedby = computed(
    () => [props.hint ? `${props.id}-hint` : null, props.error ? `${props.id}-error` : null].filter(Boolean).join(' ') || undefined,
);
</script>

<template>
    <div>
        <label :for="id" :class="['mb-2 block text-sm font-semibold text-ink-900', hideLabel ? 'sr-only' : '']">
            {{ label }}
            <span v-if="required" class="text-red-700" aria-hidden="true">*</span>
            <span v-else class="font-normal text-slate-text">({{ t('optional') }})</span>
        </label>
        <slot :id="id" :describedby="describedby" :invalid="error ? 'true' : undefined" />
        <p v-if="hint" :id="`${id}-hint`" class="mt-2 text-sm text-slate-text">{{ hint }}</p>
        <p v-if="error" :id="`${id}-error`" class="mt-2 text-sm font-medium text-red-700" role="alert">{{ error }}</p>
    </div>
</template>
