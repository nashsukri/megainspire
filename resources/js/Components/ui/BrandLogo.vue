<script setup>
/**
 * Shows the logo uploaded in InspireONE → Settings → Branding; until then the guideline's horizontal
 * lock-up: Mi mark | MEGA / INSPIRE, with the pillars line underneath.
 */
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import BrandMark from './BrandMark.vue';

const page = usePage();
const props = defineProps({
    theme: { type: String, default: 'dark' }, // dark = on black background, light = on white
    compact: { type: Boolean, default: false },
    pillars: { type: Boolean, default: true }, // the 'Education · Entertainment · Events' line
});
// "dark" theme sits on black backgrounds, so it uses the logo made for dark backgrounds.
const uploaded = computed(() => {
    const branding = page.props.branding ?? {};
    return props.theme === 'dark' ? branding.logo_dark ?? branding.logo : branding.logo ?? branding.logo_dark;
});
</script>

<template>
    <img v-if="uploaded && !compact" :src="uploaded" alt="Mega Inspire" class="h-11 w-auto" />
    <span v-else class="inline-flex items-center gap-3" role="img" aria-label="Mega Inspire">
        <BrandMark :tone="theme === 'dark' ? 'dark' : 'light'" class="size-11 shrink-0" />
        <template v-if="!compact">
            <span :class="['h-9 w-0.5 rounded-full', theme === 'dark' ? 'bg-white/80' : 'bg-ink-950']" aria-hidden="true" />
            <span class="flex flex-col leading-none" aria-hidden="true">
                <span :class="['font-display text-[0.95rem] font-extrabold tracking-[0.04em]', theme === 'dark' ? 'text-white' : 'text-ink-950']">MEGA</span>
                <span class="font-display text-[0.95rem] font-extrabold tracking-[0.04em] text-pink-400">INSPIRE</span>
                <span
                    v-if="pillars"
                    :class="[
                        'mt-1.5 hidden text-[0.55rem] font-medium tracking-[0.16em] uppercase min-[400px]:block',
                        theme === 'dark' ? 'text-ink-200' : 'text-slate-text',
                    ]"
                    >Education · Entertainment · Events</span
                >
            </span>
        </template>
    </span>
</template>
