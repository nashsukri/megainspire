<script setup>
/** Inertia <Link> that keeps the visitor's language (see useLocalePath). Use for all internal links. */
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useLocalePath } from '@/composables/useLocalePath';

defineOptions({ inheritAttrs: false });
const props = defineProps({ href: { type: String, required: true } });
const { lp } = useLocalePath();
const localized = computed(() => lp(props.href));
</script>

<template>
    <Link v-bind="$attrs" :href="localized"><slot /></Link>
</template>
