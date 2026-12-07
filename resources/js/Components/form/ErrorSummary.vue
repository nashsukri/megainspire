<script setup>
/** Lists validation errors with links to each field; receives focus after a failed submit (WCAG 3.3.1). */
import { ref } from 'vue';
import { useTrans } from '@/composables/useTrans';

const props = defineProps({ errors: { type: Object, required: true }, fieldIds: { type: Object, default: () => ({}) } });
const { t } = useTrans();
const root = ref(null);
// Array errors (e.g. `portfolio_files.1`) link to their parent field.
const target = (field, ids) => ids[field] ?? ids[field.split('.')[0]] ?? field.split('.')[0];

defineExpose({ focus: () => root.value?.focus() });
</script>

<template>
    <div
        v-if="Object.keys(errors).length"
        ref="root"
        tabindex="-1"
        role="alert"
        class="rounded-2xl border border-red-200 bg-red-50 p-5 text-red-800 focus:outline-2 focus:outline-red-600"
    >
        <p class="font-semibold">{{ t('Please correct the following:') }}</p>
        <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
            <li v-for="(message, field) in errors" :key="field">
                <a :href="`#${target(field, props.fieldIds)}`" class="underline">{{ message }}</a>
            </li>
        </ul>
    </div>
</template>
