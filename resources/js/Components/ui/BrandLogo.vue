<script setup>
/**
 * Shows the logo uploaded in InspireONE → Settings → Branding; until then an interim text logo.
 */
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const props = defineProps({
    theme: { type: String, default: 'dark' }, // dark = on navy background, light = on white
    compact: { type: Boolean, default: false },
});
// "dark" theme sits on navy backgrounds, so it uses the logo made for dark backgrounds.
const uploaded = computed(() => {
    const branding = page.props.branding ?? {};
    return props.theme === 'dark' ? branding.logo_dark ?? branding.logo : branding.logo ?? branding.logo_dark;
});
</script>

<template>
    <img v-if="uploaded && !compact" :src="uploaded" alt="Mega Inspire" class="h-10 w-auto" />
    <span v-else class="inline-flex items-center gap-3" aria-label="Mega Inspire">
        <svg viewBox="0 0 40 40" class="size-10 shrink-0" aria-hidden="true">
            <rect width="40" height="40" rx="10" :fill="theme === 'dark' ? '#D5B66C' : '#14243D'" />
            <path
                d="M10 28V12.5l10 9 10-9V28"
                fill="none"
                :stroke="theme === 'dark' ? '#0B1628' : '#D5B66C'"
                stroke-width="3"
                stroke-linecap="round"
                stroke-linejoin="round"
            />
            <circle cx="20" cy="29" r="2.2" :fill="theme === 'dark' ? '#0B1628' : '#D5B66C'" />
        </svg>
        <span v-if="!compact" class="flex flex-col leading-none" aria-hidden="true">
            <span
                :class="[
                    'font-display text-[1.05rem] font-extrabold tracking-[0.18em]',
                    theme === 'dark' ? 'text-white' : 'text-navy-900',
                ]"
                >MEGA <span :class="theme === 'dark' ? 'text-gold-400' : 'text-gold-700'">INSPIRE</span></span
            >
            <span
                :class="[
                    'mt-1.5 hidden text-[0.6rem] font-medium tracking-[0.28em] uppercase min-[400px]:block',
                    theme === 'dark' ? 'text-navy-200' : 'text-slate-text',
                ]"
                >Events · Entertainment · Education</span
            >
        </span>
    </span>
</template>
