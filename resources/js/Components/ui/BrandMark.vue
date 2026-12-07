<script setup>
/**
 * The Mega Inspire "Mi" mark (Brand Identity Guideline v1.0): open ring, M, pink i.
 * Vector redrawing for interim use; replace with the designer's master file when supplied.
 *
 * tone: light  = black mark for white/light backgrounds (primary)
 *       dark   = white mark for black backgrounds (reverse)
 *       mono   = all white, for Mega Pink backgrounds (single colour)
 */
import { computed } from 'vue';

const props = defineProps({
    tone: { type: String, default: 'light' },
});

const ink = computed(() => (props.tone === 'light' ? '#000000' : '#FFFFFF'));
const accent = computed(() => (props.tone === 'mono' ? '#FFFFFF' : '#FF2B83'));
</script>

<template>
    <svg viewBox="0 0 100 100" aria-hidden="true" focusable="false">
        <path d="M88.6 71.4A42.5 42.5 0 1 1 81 22.6" fill="none" :stroke="ink" stroke-width="5.4" stroke-linecap="round" />
        <path d="M22 75V28.5h14.5l17 28 17-28H77v58h-6.5V45L55 69.5h-3.5l-21-30V75z" :fill="ink" />
        <path d="M81 45.5q0-1.5 1.5-1.5H91v25.5L81 75z" :fill="accent" />
        <circle cx="86" cy="32.5" r="5.7" :fill="accent" />
    </svg>
</template>
