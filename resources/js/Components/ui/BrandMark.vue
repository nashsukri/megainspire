<script setup>
/**
 * The Mega Inspire "Mi" mark, traced from the original logo artwork (docs/brand/original-logo.jpg).
 *
 * tone: light  = black mark for white/light backgrounds (primary)
 *       dark   = white mark for black backgrounds (reverse)
 *       mono   = all white, for Mega Pink backgrounds (single colour)
 */
import { computed } from 'vue';
import { MARK_ACCENT, MARK_INK } from '@/lib/brandMark';

const props = defineProps({
    tone: { type: String, default: 'light' },
});

const ink = computed(() => (props.tone === 'light' ? '#000000' : '#FFFFFF'));
const accent = computed(() => (props.tone === 'mono' ? '#FFFFFF' : '#FF2B83'));
</script>

<template>
    <svg viewBox="0 0 100 100" aria-hidden="true" focusable="false">
        <path :fill="ink" fill-rule="evenodd" :d="MARK_INK" />
        <path :fill="accent" fill-rule="evenodd" :d="MARK_ACCENT" />
    </svg>
</template>
