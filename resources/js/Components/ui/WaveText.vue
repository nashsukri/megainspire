<script setup>
/**
 * Wave text: letters (or words) rise in a wave when the text scrolls into view, and do a small wave
 * again on hover. Plays once per view (no endless motion), is skipped for prefers-reduced-motion,
 * and stays fully visible without JavaScript. Screen readers get the plain text (the split letters
 * are aria-hidden), so headings read normally.
 */
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
    text: { type: String, default: '' },
    by: { type: String, default: 'letter' }, // letter | word
    delay: { type: Number, default: 0 }, // ms before the first unit moves
    step: { type: Number, default: null }, // ms between units (default: 28 letters / 70 words)
});

const words = computed(() => (props.text ?? '').split(/\s+/).filter(Boolean));

// Running index over all units so the wave flows across word boundaries.
const units = computed(() => {
    let i = 0;
    return words.value.map((word) => (props.by === 'word' ? [{ ch: word, i: i++ }] : [...word].map((ch) => ({ ch, i: i++ }))));
});

const style = computed(() => ({
    '--wave-delay': `${props.delay}ms`,
    '--wave-step': `${props.step ?? (props.by === 'word' ? 70 : 28)}ms`,
}));

const root = ref(null);
const ready = ref(false);
const waving = ref(false);
const bobbing = ref(false);
let observer = null;

function start() {
    requestAnimationFrame(() => (waving.value = true));
}

function replay() {
    if (!waving.value || !root.value) return;
    bobbing.value = false;
    void root.value.offsetWidth; // restart the CSS animation
    bobbing.value = true;
}

onMounted(() => {
    if (!words.value.length || window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) return;
    ready.value = true;

    const rect = root.value.getBoundingClientRect();
    if (rect.top < window.innerHeight && rect.bottom > 0) return start();
    if (!('IntersectionObserver' in window)) return start();

    observer = new IntersectionObserver(
        (entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                start();
                observer.disconnect();
            }
        },
        { rootMargin: '0px 0px -10% 0px' },
    );
    observer.observe(root.value);
});

onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <span ref="root" :class="['wave-text', { 'wave-ready': ready, 'is-waving': waving, 'wave-bob': bobbing }]" :style="style" @mouseenter="replay">
        <span class="sr-only">{{ text }}</span>
        <span aria-hidden="true">
            <template v-for="(word, w) in units" :key="w">
                <span class="inline-block whitespace-nowrap">
                    <span v-for="unit in word" :key="unit.i" class="wave-unit" :style="{ '--wave-i': unit.i }">{{ unit.ch }}</span>
                </span>
                <template v-if="w < units.length - 1">{{ ' ' }}</template>
            </template>
        </span>
    </span>
</template>
